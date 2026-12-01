<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/admin.php';

send_cors_headers();
$context=require_admin('content.manage');
$db=get_db();
$method=$_SERVER['REQUEST_METHOD']??'GET';

function blog_admin_slug(string $value): string {
    return trim((string)preg_replace('/-+/', '-', preg_replace('/[^a-z0-9-]+/', '-', strtolower(trim($value)))),'-');
}
function blog_admin_text(mixed $value,int $max): string { return mb_substr(trim((string)$value),0,$max); }
function blog_admin_content(array $body): array {
    $excerpt=blog_admin_text($body['excerpt']??'',320);
    $author=blog_admin_text($body['author']??'',120);
    $category=blog_admin_text($body['category']??'',80);
    $categoryKey=blog_admin_slug((string)($body['category_key']??$category));
    $heroImage=blog_admin_text($body['hero_image']??'',500);
    $heroAlt=blog_admin_text($body['hero_alt']??'',220);
    if(mb_strlen($excerpt)<30)json_response(422,['success'=>false,'message'=>'Write an excerpt of at least 30 characters.','field'=>'excerpt']);
    if(mb_strlen($author)<2)json_response(422,['success'=>false,'message'=>'Enter the article author.','field'=>'author']);
    if($category===''||$categoryKey==='')json_response(422,['success'=>false,'message'=>'Choose or enter a category.','field'=>'category']);
    if($heroImage!==''&&!preg_match('~^(?:/conscious/(?:api/files\.php\?id=[a-f0-9-]{36}|assets/images/[A-Za-z0-9/_ .%+-]+\.(?:jpg|jpeg|png|webp))|https://[A-Za-z0-9.-]+(?::443)?/[A-Za-z0-9/_?=&%#.+~-]+)$~i',$heroImage))json_response(422,['success'=>false,'message'=>'Upload a valid cover image.','field'=>'hero_image']);
    if($heroImage!==''&&mb_strlen($heroAlt)<5)json_response(422,['success'=>false,'message'=>'Describe the cover image for accessibility.','field'=>'hero_alt']);
    $blocks=[];$source=is_array($body['body']??null)?$body['body']:[];
    if(count($source)>80)json_response(422,['success'=>false,'message'=>'An article can contain at most 80 content blocks.']);
    foreach($source as $index=>$block){
        if(!is_array($block))continue;$type=(string)($block['type']??'paragraph');
        if(!in_array($type,['paragraph','heading','quote','list','image'],true))continue;
        if($type==='list'){$items=[];foreach((array)($block['items']??[]) as $item){$item=blog_admin_text($item,500);if($item!=='')$items[]=$item;}if($items)$blocks[]=['type'=>'list','items'=>array_slice($items,0,30)];continue;}
        if($type==='image'){$src=blog_admin_text($block['src']??'',500);$alt=blog_admin_text($block['alt']??'',220);$caption=blog_admin_text($block['caption']??'',300);$valid=$src!==''&&preg_match('~^(?:/conscious/(?:api/files\.php\?id=[a-f0-9-]{36}|assets/images/[A-Za-z0-9/_ .%+-]+\.(?:jpg|jpeg|png|webp))|https://[A-Za-z0-9.-]+(?::443)?/[A-Za-z0-9/_?=&%#.+~-]+)$~i',$src);if(!$valid)json_response(422,['success'=>false,'message'=>'Upload a valid image for article block '.($index+1).'.','field'=>'blocks']);if(mb_strlen($alt)<5)json_response(422,['success'=>false,'message'=>'Describe the image in article block '.($index+1).'.','field'=>'blocks']);$blocks[]=['type'=>'image','src'=>$src,'alt'=>$alt,'caption'=>$caption];continue;}
        $text=blog_admin_text($block['text']??'',$type==='heading'?220:5000);if($text==='')continue;$entry=['type'=>$type,'text'=>$text];if($type==='quote')$entry['cite']=blog_admin_text($block['cite']??'',160);$blocks[]=$entry;
    }
    if(!$blocks)json_response(422,['success'=>false,'message'=>'Add at least one article content block.','field'=>'blocks']);
    $seoTitle=blog_admin_text($body['seo_title']??'',70);$seoDescription=blog_admin_text($body['seo_description']??$excerpt,170);
    return ['category'=>$category,'category_key'=>$categoryKey,'hero_image'=>$heroImage,'hero_alt'=>$heroAlt,'image_caption'=>blog_admin_text($body['image_caption']??'',300),'excerpt'=>$excerpt,'author'=>$author,'reading_minutes'=>max(1,min(60,(int)($body['reading_minutes']??5))),'is_featured'=>!empty($body['is_featured']),'seo_title'=>$seoTitle,'seo_description'=>$seoDescription,'body'=>$blocks];
}
function blog_admin_output(array $row): array {
    $content=json_decode((string)$row['content_json'],true);if(!is_array($content))$content=[];
    $status=(string)$row['status'];if($status==='published'&&!empty($row['starts_at'])&&strtotime((string)$row['starts_at'])>time())$status='scheduled';
    return ['id'=>$row['id'],'slug'=>$row['slug'],'title'=>$row['title'],'status'=>$status,'starts_at'=>$row['starts_at'],'ends_at'=>$row['ends_at'],'created_at'=>$row['created_at'],'updated_at'=>$row['updated_at'],'published_at'=>$row['published_at'],'content'=>$content];
}

if($method==='GET'){
    $id=trim((string)($_GET['id']??''));
    if($id!==''){$stmt=$db->prepare('SELECT * FROM cms_entries WHERE id=:id AND entry_type="blog" LIMIT 1');$stmt->execute(['id'=>$id]);$row=$stmt->fetch();if(!$row)json_response(404,['success'=>false,'message'=>'Blog post not found.']);json_response(200,['success'=>true,'post'=>blog_admin_output($row)]);}
    $page=max(1,(int)($_GET['page']??1));$perPage=max(5,min(50,(int)($_GET['per_page']??10)));$offset=($page-1)*$perPage;
    $q=trim((string)($_GET['q']??''));$status=trim((string)($_GET['status']??''));$category=trim((string)($_GET['category']??''));
    $where=['entry_type="blog"'];$params=[];
    if($q!==''){$where[]='(title LIKE :q1 OR slug LIKE :q2 OR JSON_UNQUOTE(JSON_EXTRACT(content_json,"$.author")) LIKE :q3)';$params['q1']=$params['q2']=$params['q3']='%'.$q.'%';}
    if($status==='scheduled')$where[]='status="published" AND starts_at>UTC_TIMESTAMP()';elseif(in_array($status,['draft','published','archived'],true)){$where[]='status=:status';$params['status']=$status;if($status==='published')$where[]='(starts_at IS NULL OR starts_at<=UTC_TIMESTAMP())';}
    if($category!==''){$where[]='JSON_UNQUOTE(JSON_EXTRACT(content_json,"$.category_key"))=:category';$params['category']=$category;}
    $whereSql=implode(' AND ',$where);
    $count=$db->prepare('SELECT COUNT(*) FROM cms_entries WHERE '.$whereSql);$count->execute($params);$total=(int)$count->fetchColumn();
    $stmt=$db->prepare('SELECT * FROM cms_entries WHERE '.$whereSql.' ORDER BY COALESCE(updated_at,created_at) DESC LIMIT '.$perPage.' OFFSET '.$offset);$stmt->execute($params);
    $posts=array_map('blog_admin_output',$stmt->fetchAll());
    $stats=['total'=>(int)$db->query('SELECT COUNT(*) FROM cms_entries WHERE entry_type="blog"')->fetchColumn(),'published'=>(int)$db->query('SELECT COUNT(*) FROM cms_entries WHERE entry_type="blog" AND status="published" AND (starts_at IS NULL OR starts_at<=UTC_TIMESTAMP())')->fetchColumn(),'scheduled'=>(int)$db->query('SELECT COUNT(*) FROM cms_entries WHERE entry_type="blog" AND status="published" AND starts_at>UTC_TIMESTAMP()')->fetchColumn(),'draft'=>(int)$db->query('SELECT COUNT(*) FROM cms_entries WHERE entry_type="blog" AND status="draft"')->fetchColumn(),'archived'=>(int)$db->query('SELECT COUNT(*) FROM cms_entries WHERE entry_type="blog" AND status="archived"')->fetchColumn()];
    $categories=$db->query('SELECT DISTINCT JSON_UNQUOTE(JSON_EXTRACT(content_json,"$.category_key")) category_key,JSON_UNQUOTE(JSON_EXTRACT(content_json,"$.category")) category FROM cms_entries WHERE entry_type="blog" ORDER BY category')->fetchAll();
    json_response(200,['success'=>true,'posts'=>$posts,'stats'=>$stats,'categories'=>$categories,'pagination'=>['page'=>$page,'per_page'=>$perPage,'total'=>$total,'pages'=>max(1,(int)ceil($total/$perPage))]]);
}

if(!in_array($method,['POST','PUT','DELETE'],true))json_response(405,['success'=>false,'message'=>'Method not allowed.']);
require_csrf();$body=get_json_body();$id=trim((string)($body['id']??''));
if($method==='DELETE'){
    if(!preg_match('/^[a-f0-9-]{36}$/i',$id))json_response(422,['success'=>false,'message'=>'Select a valid blog post.']);
    $stmt=$db->prepare('UPDATE cms_entries SET status="archived",updated_at=UTC_TIMESTAMP() WHERE id=:id AND entry_type="blog"');$stmt->execute(['id'=>$id]);if(!$stmt->rowCount())json_response(404,['success'=>false,'message'=>'Blog post not found.']);audit_event('admin.blog_archived','cms_entry',$id,[],['type'=>'admin','id'=>$context['admin']['id']]);json_response(200,['success'=>true,'message'=>'Blog post archived.']);
}
$title=blog_admin_text($body['title']??'',180);if(mb_strlen($title)<3)json_response(422,['success'=>false,'message'=>'Enter a title of at least 3 characters.','field'=>'title']);
$slug=blog_admin_slug((string)($body['slug']??$title));if($slug===''||mb_strlen($slug)>180)json_response(422,['success'=>false,'message'=>'Enter a valid URL slug.','field'=>'slug']);
$content=blog_admin_content($body);$requested=(string)($body['status']??'draft');if(!in_array($requested,['draft','published','scheduled','archived'],true))$requested='draft';
$starts=trim((string)($body['starts_at']??''));$starts=$starts!==''?gmdate('Y-m-d H:i:s',strtotime($starts)):null;
if($requested==='scheduled'){if(!$starts||strtotime($starts)<=time())json_response(422,['success'=>false,'message'=>'Choose a future publication date.','field'=>'starts_at']);$status='published';}else{$status=$requested;if($status==='published'&&$starts&&strtotime($starts)>time())$starts=null;}
$encoded=json_encode($content,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
try{
 if($method==='POST'){$id=uuid_string();$publishedAt=$status==='published'&&($starts===null||strtotime($starts)<=time())?gmdate('Y-m-d H:i:s'):null;$db->prepare('INSERT INTO cms_entries (id,entry_type,slug,title,content_json,status,starts_at,ends_at,created_by,created_at,updated_at,published_at) VALUES (:id,"blog",:slug,:title,:content,:status,:starts,NULL,:admin,UTC_TIMESTAMP(),UTC_TIMESTAMP(),:published)')->execute(['id'=>$id,'slug'=>$slug,'title'=>$title,'content'=>$encoded,'status'=>$status,'starts'=>$starts,'admin'=>$context['admin']['id'],'published'=>$publishedAt]);audit_event('admin.blog_created','cms_entry',$id,['status'=>$requested],['type'=>'admin','id'=>$context['admin']['id']]);json_response(201,['success'=>true,'message'=>'Blog post created.','id'=>$id]);}
 if(!preg_match('/^[a-f0-9-]{36}$/i',$id))json_response(422,['success'=>false,'message'=>'Select a valid blog post.']);
 $publishedAt=$status==='published'&&($starts===null||strtotime($starts)<=time())?gmdate('Y-m-d H:i:s'):null;$stmt=$db->prepare('UPDATE cms_entries SET slug=:slug,title=:title,content_json=:content,status=:status,starts_at=:starts,updated_at=UTC_TIMESTAMP(),published_at=IF(:published IS NOT NULL,COALESCE(published_at,:published_value),published_at) WHERE id=:id AND entry_type="blog"');$stmt->execute(['slug'=>$slug,'title'=>$title,'content'=>$encoded,'status'=>$status,'starts'=>$starts,'published'=>$publishedAt,'published_value'=>$publishedAt,'id'=>$id]);$check=$db->prepare('SELECT 1 FROM cms_entries WHERE id=:id AND entry_type="blog"');$check->execute(['id'=>$id]);if(!$check->fetchColumn())json_response(404,['success'=>false,'message'=>'Blog post not found.']);audit_event('admin.blog_updated','cms_entry',$id,['status'=>$requested],['type'=>'admin','id'=>$context['admin']['id']]);json_response(200,['success'=>true,'message'=>'Blog post saved.','id'=>$id]);
}catch(PDOException $error){if((string)$error->getCode()==='23000')json_response(409,['success'=>false,'message'=>'That URL slug is already used by another post.','field'=>'slug']);throw $error;}
