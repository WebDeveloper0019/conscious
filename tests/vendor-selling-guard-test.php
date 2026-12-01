<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);

function selling_guard_check(bool $condition,string $message): void {
    if(!$condition)throw new RuntimeException($message);
    fwrite(STDOUT,"PASS {$message}\n");
}

try{
    $root=dirname(__DIR__);
    foreach(['products.php','product-images.php','variants.php'] as $file){
        $source=file_get_contents($root.'/api/vendor/'.$file);
        selling_guard_check(is_string($source)&&str_contains($source,'require_vendor(false)'),$file.' permits authenticated onboarding draft work');
    }
    $reviewSource=file_get_contents($root.'/api/vendor/product-review.php');
    selling_guard_check(is_string($reviewSource)&&str_contains($reviewSource,'require_vendor(true)'),'product-review.php requires a fully approved vendor');
    $vendorGuard=file_get_contents($root.'/api/lib/vendor.php');
    selling_guard_check(is_string($vendorGuard)&&str_contains($vendorGuard,"\$vendor['verification_status']==='approved'")&&str_contains($vendorGuard,"\$vendor['onboarding_status']!=='completed'"),'selling guard checks approval and completed onboarding');
    fwrite(STDOUT,"Vendor selling guard tests passed.\n");
}catch(Throwable $error){
    fwrite(STDERR,'FAIL '.$error->getMessage()."\n");
    exit(1);
}
