<?php
// Only the authenticated account route and the verified court seat route
// load this file. Identity and profile ownership come from the account store.
declare(strict_types=1);
if(!defined('FOURBAG_INTERNAL')){http_response_code(404);exit;}

final class BagArt21 {
    private const MAX_INPUT=921600;    // JPEG bytes
    private const MAX_OUTPUT=1572800;  // data URL under 2 MiB
    private const MAX_REPLY=3145728;
    private const LEGACY='The design store needs attention. Check private storage.';
    private static function token(mixed $s):bool{
        return is_string($s)&&preg_match('/^[a-f0-9]{32}$/D',$s)===1;
    }
    private static function env(string $key):string{
        $s=function_exists('getenv')?getenv($key):false;
        if($s===false)$s=$_SERVER[$key]??$_ENV[$key]??'';
        return is_string($s)?trim($s):'';
    }
    private static function settings(string $dir):array{
        $env=self::env('FOURBAG_OPENAI_API_KEY');
        $model=self::env('FOURBAG_IMAGE_MODEL');
        if(!preg_match('/^gpt-image-[a-zA-Z0-9.-]{1,56}$/D',$model))$model='gpt-image-2.5-flare';
        $key=$env?:readDiskJson($dir.'/provider.json',[])['key']??'';
        if(!is_string($key)||!preg_match('/^[A-Za-z0-9._-]{12,768}$/D',$key))$key='';
        return [['configured'=>$key!=='','environment'=>$env!=='','model'=>$model],$key];
    }
    private static function folder(string $dir,?string $uid=null):string{
        $base=$dir.'/bag-art';
        checkDir($base);
        if($uid!==null){
            if(!self::token($uid))fail(503,self::LEGACY);
            $base.='/'.$uid;
            checkDir($base);
        }
        return $base;
    }
    // Account metadata and textures live together outside the document root
    // across SQL activation. The existing accounts.lock serializes updates.
    private static function ledger(string $folder):array{
        $file=$folder.'/designs.json';
        $a=readDiskJson($file,['granted'=>3,'grants'=>[],'made'=>[],'equipped'=>[],'jobs'=>[]]);
        foreach(['made','grants','equipped','jobs'] as $k)if(!is_array($a[$k]??null))fail(503,self::LEGACY);
        if(!is_int($a['granted']??null)||$a['granted']<count($a['made']))fail(503,self::LEGACY);
        // A crashed worker can leave a reservation. A JPEG is complete only
        // after atomic rename. Resolve that case without another paid call.
        $changed=false;
        foreach($a['jobs'] as $id=>$job){
            if(!self::token($id))fail(503,self::LEGACY);
            if(is_file($folder.'/'.$id.'.jpg'))$a['made'][$id]=['name'=>$job['name'],'fingerprint'=>$job['fingerprint']];
            elseif($job['until']>=time())continue;
            unset($a['jobs'][$id]);$changed=true;
        }
        if($changed)self::save($folder,$a);
        return $a;
    }
    private static function save(string $folder,array $a):void{
        writeFileAtomic($folder.'/designs.json',json_encode($a,JSON_OPTIONS));
    }
    private static function remaining(array $a):int{
        return max(0,$a['granted']-count($a['made'])-count($a['jobs']));
    }
    private static function view(array $a,array $settings):array{
        $list=[];
        foreach($a['made'] as $id=>$item)$list[]=['id'=>$id,'name'=>$item['name']];
        return ['remaining'=>self::remaining($a),'configured'=>$settings['configured'],
            'designs'=>$list,'equipped'=>(object)$a['equipped']];
    }
    private static function image(string $folder,array $a,mixed $id):string{
        if(!self::token($id)||!isset($a['made'][$id]))fail(404,'That design is unavailable.');
        $file=$folder.'/'.$id.'.jpg';
        if(is_link($file)||!is_file($file))fail(404,'That design is unavailable.');
        $data=@file_get_contents($file,false,null,0,self::MAX_OUTPUT+1);
        if(!$data||strlen($data)>self::MAX_OUTPUT)fail(503,self::LEGACY);
        return 'data:image/jpeg;base64,'.base64_encode($data);
    }
    public static function seat(string $dir,array $owner,string $profile):never{
        $folder=self::folder($dir,$owner['id']);$a=self::ledger($folder);
        $id=$a['equipped'][$profile]??'';
        $image=$id===''?'':self::image($folder,$a,$id);
        CourtStore::$active?->commit();
        send(['ok'=>true,'image'=>$image]);
    }
    // Bound dimensions and payload before sending any reference. Discard
    // EXIF, comments and other APP metadata from the JPEG header.
    private static function jpeg(mixed $encoded,int $max):?string{
        if(!is_string($encoded)||strlen($encoded)>4*ceil($max/3))return null;
        $data=base64_decode($encoded,true);
        if(!$data||strlen($data)>$max||!str_starts_with($data,"\xff\xd8")||!str_ends_with($data,"\xff\xd9"))return null;
        $info=@getimagesizefromstring($data);
        if(!$info||$info[2]!==2||min($info[0],$info[1])<8||max($info[0],$info[1])>4096)return null;
        $n=strlen($data);$out="\xff\xd8";$i=2;
        while($i+4<$n){
            if(ord($data[$i])!==255)return null;
            $start=$i;while($i<$n&&ord($data[$i])===255)++$i;
            if($i+3>=$n)return null;
            $type=ord($data[$i++]);
            $len=(ord($data[$i])<<8)+ord($data[$i+1]);
            if($len<2||$i+$len>$n)return null;
            if($type===218)return $i+$len+2<$n?$out.substr($data,$start):null;
            $i+=$len;
            if(($type<225||$type>239)&&$type!==254)$out.=substr($data,$start,$i-$start);
        }
        return null;
    }
    private static function provider(string $key,string $model,string $prompt,string $reference):array{
        $instruction='Create one square, full-bleed, flat textile print for a beanbag toss game. '
          .'Fill the entire square with artwork. No bag mockup, game board, scene, edge seams, frame or margin. '
          .'Keep the central motif bold and legible at small sizes. Family-friendly, original artwork only. '
          .($reference!==''?'Adapt the uploaded artwork as the design reference. ':'')
          .'Design request: '.$prompt;
        $data=['model'=>$model,'prompt'=>$instruction,'quality'=>'medium','size'=>'1024x1024',
             'output_format'=>'jpeg','output_compression'=>88,'n'=>1];
        $endpoint='https://api.openai.com/v1/images/';
        if($reference===''){
            $endpoint.='generations';$body=json_encode($data,JSON_OPTIONS);$content='application/json';
        }else{
            $endpoint.='edits';$sep='Fourbag'.bin2hex(random_bytes(24));
            $content='multipart/form-data; boundary='.$sep;$body='';
            foreach($data as $k=>$v)$body.="--$sep\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n";
            $body.="--$sep\r\nContent-Disposition: form-data; name=\"image[]\"; filename=\"print.jpg\"\r\nContent-Type: image/jpeg\r\n\r\n".$reference."\r\n--$sep--\r\n";
        }
        $headers=['Authorization: Bearer '.$key,'Content-Type: '.$content,'Accept: application/json','Connection: close'];
        $status=0;$raw='';
        if(function_exists('curl_init')){
            $ch=curl_init($endpoint);
            curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>$headers,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,
                CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>12,CURLOPT_TIMEOUT=>145,
                CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_WRITEFUNCTION=>static function($unused,string $part)use(&$raw):int{
                    if(strlen($raw)+strlen($part)>self::MAX_REPLY)return 0;
                    $raw.=$part;return strlen($part);
                }]);
            if(@curl_exec($ch)!==false)$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
        }elseif(ini_get('allow_url_fopen')&&in_array('https',stream_get_wrappers(),true)){
            $context=stream_context_create(['http'=>['method'=>'POST','header'=>$headers,'content'=>$body,
                  'timeout'=>145,'ignore_errors'=>true,'max_redirects'=>0,'follow_location'=>0],
                  'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false]]);
            $stream=@fopen($endpoint,'rb',false,$context);
            if($stream){
                $meta=stream_get_meta_data($stream)['wrapper_data']??[];
                foreach($meta as $line)if(preg_match('~^HTTP/\S+ (\d{3})~',$line,$match))$status=(int)$match[1];
                $raw=@stream_get_contents($stream,self::MAX_REPLY+1);
                fclose($stream);
            }
        }else return [null,'The host needs PHP cURL or HTTPS stream support.'];
        if($status===401||$status===403)return [null,'Ask the administrator to verify the API key and model access.'];
        if($status===429)return [null,'The image service is busy or out of credits. Try later.'];
        if($status===400||$status===422)return [null,'The image service declined the request. Try a different prompt or reference.'];
        if($status!==200||!is_string($raw)||strlen($raw)>self::MAX_REPLY)return [null,'Image generation is unavailable. Please try later.'];
        $decoded=json_decode($raw,true,16);
        $image=self::jpeg($decoded['data'][0]['b64_json']??null,self::MAX_OUTPUT);
        return [$image,'The image service did not return a usable JPEG.'];
    }
    public static function route(object $p,string $dir,array $db,array $user,$lock):never{
        $root=self::folder($dir);
        [$settings,$key]=self::settings($root);
        if(in_array($p->op,['bagSettings','bagKey','bagGrant'],true)){
            if(!$user['admin'])fail(403,'Administrator access required.');
            if($p->op==='bagSettings')response($db,$user,['art'=>$settings]);
            if($p->op==='bagKey'){
                need(is_string($p->apiKey),'Provide an API key or clear the field.');
                $value=trim($p->apiKey);
                need($value===''||preg_match('/^sk-[A-Za-z0-9._-]{9,765}$/D',$value)===1,'Check the API key format.');
                if($settings['environment']&&$value!=='')fail(409,'The host environment controls the API key.');
                writeFileAtomic($root.'/provider.json',json_encode($value===''?[]:['key'=>$value],JSON_OPTIONS));
                response($db,$user,['art'=>self::settings($root)[0]]);
            }
            need(self::token($p->id)&&isset($db['users'][$p->id])&&self::token($p->requestId)
                &&is_int($p->count)&&$p->count>=1&&$p->count<=30,'Select an account and 1–30 designs.');
            $folder=self::folder($dir,$p->id);$a=self::ledger($folder);
            $request=$p->requestId;
            if(isset($a['grants'][$request])){
                if($a['grants'][$request]!==$p->count)fail(409,'Use a new request for a different grant.');
            }else{
                $a['grants'][$request]=$p->count;$a['granted']+=$p->count;
                self::save($folder,$a);
            }
            response($db,$user,['remaining'=>self::remaining($a)]);
        }
        $folder=self::folder($dir,$user['id']);$a=self::ledger($folder);
        if($p->op==='bagImage')response($db,$user,['image'=>self::image($folder,$a,$p->id)]);
        if($p->op==='bagEquip'){
            $players=readJson(rosterPath($dir,$user),[]);
            ownedProfile($players,$p->player);
            if($p->id==='')unset($a['equipped'][$p->player]);
            else{
                need(self::token($p->id)&&isset($a['made'][$p->id]),'Select one of your saved designs.');
                $a['equipped'][$p->player]=$p->id;
            }
            self::save($folder,$a);
        }
        if($p->op!=='bagMake')response($db,$user,['bag'=>self::view($a,$settings)]);
        need(self::token($p->requestId)&&is_string($p->name)&&is_string($p->prompt)&&is_string($p->reference),'Check design fields.');
        $name=trim($p->name);$prompt=trim($p->prompt);$reference='';
        need(preg_match('/^[^\p{Cc}\p{Cf}]{1,36}$/uD',$name)===1,'Enter a design name of up to 36 characters.');
        need(preg_match('/^.{0,600}$/usD',$prompt)===1&&!str_contains($prompt,chr(0)),'Use a description of up to 600 characters.');
        if($p->reference!==''){
            $prefix='data:image/jpeg;base64,';
            need(str_starts_with($p->reference,$prefix),'Use a JPEG reference.');
            $reference=self::jpeg(substr($p->reference,strlen($prefix)),self::MAX_INPUT);
            need($reference!==null,'Choose a valid JPEG reference under 900 KiB.');
        }
        need($reference!==''||$prompt!=='','Add a prompt or reference image.');
        $id=$p->requestId;
        $fp=hash('sha256',json_encode([$name,$prompt],JSON_OPTIONS)."\0".$reference);
        $item=$a['made'][$id]??$a['jobs'][$id]??null;
        if($item!==null){
            if(!hash_equals($item['fingerprint'],$fp))fail(409,'Use a new request for a different design.');
            if(isset($a['jobs'][$id]))fail(409,'This design is still being made. Refresh your designs shortly.');
            response($db,$user,['bag'=>self::view($a,$settings),'id'=>$id,'image'=>self::image($folder,$a,$id)]);
        }
        if(self::remaining($a)<1)fail(409,'No designs remain. Ask an administrator to add more.');
        if($key==='')fail(503,'Image generation needs an API key from the administrator.');
        throttle($dir,'bag-make',12,600,$user['id']);
        $token=bin2hex(random_bytes(16));
        $a['jobs'][$id]=['name'=>$name,'fingerprint'=>$fp,'token'=>$token,'until'=>time()+240];
        self::save($folder,$a);
        // Never hold account, session, SQL or relay locks over provider I/O.
        CourtStore::$active?->commit();CourtStore::$active=null;
        if(!session_write_close())fail(503,'Session unavailable.');
        flock($lock,LOCK_UN);
        ignore_user_abort(true);
        if(function_exists('set_time_limit'))@set_time_limit(180);
        try{[$jpeg,$problem]=self::provider($key,$settings['model'],$prompt,$reference);}
        catch(Throwable $ex){$jpeg=null;$problem='Image generation is temporarily unavailable.';}
        // Match the original session before returning any private data.
        if(!session_start())fail(503,'Session unavailable.');
        lockStore($lock);
        $a=self::ledger($folder);
        if(($a['jobs'][$id]['token']??null)!==$token)fail(409,'This request expired. Check your designs.');
        unset($a['jobs'][$id]);
        if(!$jpeg){
            self::save($folder,$a);
            fail(502,$problem.' No design credit was used.');
        }
        $db=indexData($dir);
        $current=$db['users'][$user['id']]??null;
        if(!$current||$current['suspended']||$current['epoch']!==$user['epoch']){
            self::save($folder,$a);
            fail(401,'Please sign in again.');
        }
        writeFileAtomic($folder.'/'.$id.'.jpg',$jpeg);
        $a['made'][$id]=['name'=>$name,'fingerprint'=>$fp];
        self::save($folder,$a);
        if(($_SESSION['user']??null)!==$user['id']||($_SESSION['epoch']??null)!==$current['epoch'])fail(401,'Sign in to see saved designs.');
        response($db,$current,['bag'=>self::view($a,self::settings($root)[0]),'id'=>$id,'image'=>'data:image/jpeg;base64,'.base64_encode($jpeg)]);
    }
}
