<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../lib/db.php';

$db=get_db();
$db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) NOT NULL PRIMARY KEY, checksum CHAR(64) NOT NULL, applied_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
$migrationDir=__DIR__.'/../database/migrations';
$files=glob($migrationDir.'/*.sql') ?: []; sort($files,SORT_STRING);
$applied=$db->query('SELECT version,checksum FROM schema_migrations')->fetchAll(PDO::FETCH_KEY_PAIR);

foreach($files as $file){
    $version=basename($file,'.sql'); $sql=file_get_contents($file);
    $normalizedSql=str_replace(["\r\n","\r"],"\n",(string)$sql);
    $checksum=hash('sha256',$normalizedSql);
    if(isset($applied[$version])){
        // Older Windows installations stored CRLF hashes. Accept only newline
        // equivalents; any actual SQL change must still stop the upgrade.
        $knownHashes=[$checksum,hash('sha256',(string)$sql),hash('sha256',str_replace("\n","\r\n",$normalizedSql))];
        // Fresh installs create the corrected active-cart key directly. Older
        // installations retain the equivalent schema after migration 0036.
        if ($version === '0004_commerce_fulfilment'
            && $checksum === '4f4d7a2dc99f8de645e0f615a7ab411dba2e444ff2baa247154211089164e228') {
            $knownHashes[] = '3ae8ba4ed9e2344c8a1b5ec9ea848701cf9e55968895376698cef5a1582fd253';
            $knownHashes[] = 'e0568ee2fdc812cccc68be4ec6807348ccf6e510ae03af927af77e319eba0240';
        }
        // This migration was corrected for MariaDB's CHAR padding rules after
        // some installations had already applied the original equivalent SQL.
        if ($version === '0036_cart_active_only_unique'
            && $checksum === '47d4c5b785b4d04c052dd06a9898975f69b155a84245fcba406e622a3287fb03') {
            $knownHashes[] = '6261a0cd3a543fc1dfeb7592702702d0ae71e46ee1b0832fab6fb20028d197b3';
            $knownHashes[] = '7fb485d02668c67631cbc588f04636e7bd83d5a778871cb6cc3736b88a2c4f32';
            $knownHashes[] = '1c5262e729dfaf111e498818346afd5644d4b92090b6b5e7d5427849b83611ae';
            $knownHashes[] = '165fca27057563880542a768ee54d6f9a7b0345da493b3665f19a83024860984';
        }
        // MariaDB also pads CHAR guest-token values in generated columns.
        // RTRIM keeps the unique active-cart key portable across local and
        // Hostinger MariaDB while remaining equivalent for 64-char hashes.
        if ($version === '0041_guest_checkout'
            && $checksum === '11ae5770e9a44aedffbb5071bcbb77816b77af69200721ffc266a9386c487599') {
            $knownHashes[] = '2d9b3b69b0728cf758b37c478c0e96cbbb0ad8cdcb514d1d0890a26bb5fa68ae';
            $knownHashes[] = 'fcba58293a0fe7bb59e57cc53e87f34c58362a66778a15d5fba0cae12dc06818';
        }
        // The production release builder removes the local /conscious URL
        // prefix from seeded banner URLs. Accept the source-install hashes
        // because the normalized production SQL is otherwise equivalent.
        if ($version === '0037_home_hero_banners'
            && $checksum === '7103f9d7576fcba26ad6f70cc66a4deaf3b5dd92d334b7e4eb756c54398c329c') {
            $knownHashes[] = 'f2eda5ecbfa8c9f0130e83ed38b03b224524c8d7549e5e1e49e49f8ebe0baf5e';
            $knownHashes[] = '6f6c320b8e32933f1d9ee063dd4b055c7f6df62d6beb5f127d343a7dac21768a';
        }
        if ($version === '0038_home_hero_featured_photo'
            && $checksum === 'cc5440c122b4d5dc4bccb720dcedd619ee2aa164da8739f8770edb4e8e10ca7e') {
            $knownHashes[] = '22cc59438f1483e3b4f9eb37fbca4bacfbbb56afedb44ee3a0f9c473a2950ae0';
            $knownHashes[] = '603915097721b78453fc035b1777eb5ef34a1f4820c4a99eb8e956b54ab5680d';
        }
        if(!in_array((string)$applied[$version],$knownHashes,true)){fwrite(STDERR,"Migration checksum changed: {$version}\n");exit(1);} continue;
    }
    try{
        $db->exec((string)$sql);
        $stmt=$db->prepare('INSERT INTO schema_migrations (version,checksum,applied_at) VALUES (:version,:checksum,UTC_TIMESTAMP())');
        $stmt->execute(['version'=>$version,'checksum'=>$checksum]);
        fwrite(STDOUT,"Applied {$version}\n");
    }catch(Throwable $e){fwrite(STDERR,"Failed {$version}: {$e->getMessage()}\n");exit(1);}
}
fwrite(STDOUT,"Database is up to date.\n");
