<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/admin.php';
require_once __DIR__.'/../lib/upload.php';
send_cors_headers();$context=require_admin('content.manage');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST')json_response(405,['success'=>false,'message'=>'Method not allowed.']);
require_csrf();$file=$_FILES['image']??null;if(!is_array($file))json_response(422,['success'=>false,'message'=>'Choose a blog image.']);
$asset=store_private_upload($file,'admin',$context['admin']['id'],'blog_image',['image/jpeg','image/png','image/webp'],5*1024*1024);
get_db()->prepare('UPDATE file_assets SET visibility="public" WHERE id=:id')->execute(['id'=>$asset['id']]);
audit_event('admin.blog_image_uploaded','file_asset',$asset['id'],['purpose'=>'blog_image'],['type'=>'admin','id'=>$context['admin']['id']]);
json_response(201,['success'=>true,'message'=>$asset['scan_status']==='bypassed'?'Image uploaded with the authorised local scan bypass.':'Image uploaded and queued for security scanning.','file_id'=>$asset['id'],'url'=>'/conscious/api/files.php?id='.rawurlencode($asset['id']),'scan_status'=>$asset['scan_status']]);
