<?php
namespace Tests\Unit\Http;

use App\Consultant\core\Cookie\CookieManager;
use App\Consultant\core\Http\ApiClient;
use App\Consultant\core\Http\ArrayHttpCacheStore;
use App\Consultant\core\Support\GlobalRegistry;
use App\Consultant\core\Support\UserHeaderProvider;
use RuntimeException;

final class ApiClientCacheTest
{
    public static function run(): void { self::persistentEtagAndReplacement(); self::responseWithoutEtagInvalidatesOldEntry(); self::freshMaxAgeUsesZeroRequests(); self::expiredMaxAgeRevalidates(); self::noCacheAlwaysRevalidates(); self::defaultTtlExpiresAndRevalidates(); self::expiredEntryWithoutEtagIsDiscarded(); self::noStoreDoesNotPersist(); self::notModifiedNoStoreDoesNotPersist(); self::keyIsolationAndNormalization(); self::writesAndErrors(); self::loginReturnsErrorBody(); self::deleteHasNoJsonPayload(); }

    private static function persistentEtagAndReplacement(): void {
        self::identity('etag-user'); $store = new ArrayHttpCacheStore(); $calls=[]; $now=1000;
        self::client([['status'=>200,'headers'=>"ETag: v1\r\nCache-Control: no-cache\r\n",'body'=>'{"x":1}']], $calls, $store, $now)->get('/a');
        self::same(['x'=>1], self::client([['status'=>304,'headers'=>'','body'=>'']], $calls, $store, $now)->get('/a')['data'], '304 returns v1 body'); self::header($calls[1][2], 'If-None-Match: v1');
        self::same(['x'=>2], self::client([['status'=>200,'headers'=>"ETag: v2\r\nCache-Control: no-cache\r\n",'body'=>'{"x":2}']], $calls, $store, $now)->get('/a')['data'], '200 replaces v1'); self::header($calls[2][2], 'If-None-Match: v1');
        self::same(['x'=>2], self::client([['status'=>304,'headers'=>'','body'=>'']], $calls, $store, $now)->get('/a')['data'], '304 returns v2 body'); self::header($calls[3][2], 'If-None-Match: v2');
    }
    private static function responseWithoutEtagInvalidatesOldEntry(): void {
        self::identity('no-etag-user'); $store = new ArrayHttpCacheStore(); $calls=[]; $now=1000;
        self::client([['status'=>200,'headers'=>"ETag: v1\r\nCache-Control: no-cache\r\n",'body'=>'{"v":1}']], $calls, $store, $now)->get('/resource');
        self::client([['status'=>200,'headers'=>'','body'=>'{"v":2}']], $calls, $store, $now)->get('/resource'); self::header($calls[1][2], 'If-None-Match: v1');
        $result = self::client([['status'=>304,'headers'=>'','body'=>'']], $calls, $store, $now)->get('/resource'); self::noHeader($calls[2][2], 'If-None-Match:'); self::same(false, $result['success'], '304 cannot revive removed body');
    }
    private static function freshMaxAgeUsesZeroRequests(): void {
        self::identity('fresh-user'); $store=new ArrayHttpCacheStore(); $calls=[]; $now=1000;
        self::client([['status'=>200,'headers'=>"ETag: v1\r\nCache-Control: max-age=60\r\n",'body'=>'{"v":1}']],$calls,$store,$now)->get('/fresh');
        $result=self::client([], $calls,$store,$now)->get('/fresh'); self::same(['v'=>1],$result['data'],'fresh max-age body'); self::same(1,count($calls),'fresh max-age must make zero additional HTTP requests');
    }
    private static function expiredMaxAgeRevalidates(): void {
        self::identity('expired-user'); $store=new ArrayHttpCacheStore(); $calls=[]; $now=1000;
        self::client([['status'=>200,'headers'=>"ETag: v1\r\nCache-Control: max-age=60\r\n",'body'=>'{"v":1}']],$calls,$store,$now)->get('/expired'); $now=1061;
        self::same(['v'=>1],self::client([['status'=>304,'headers'=>"Cache-Control: max-age=120\r\n",'body'=>'']],$calls,$store,$now)->get('/expired')['data'],'expired 304 body'); self::header($calls[1][2],'If-None-Match: v1'); self::same(1181,$store->get(self::key('/expired'))['expires_at'],'304 refreshes expiry');
    }
    private static function noCacheAlwaysRevalidates(): void {
        self::identity('no-cache-user'); $store=new ArrayHttpCacheStore(); $calls=[]; $now=1000;
        self::client([['status'=>200,'headers'=>"ETag: nc\r\nCache-Control: no-cache\r\n",'body'=>'{"v":1}']],$calls,$store,$now)->get('/no-cache');
        self::same(['v'=>1],self::client([['status'=>304,'headers'=>'','body'=>'']],$calls,$store,$now)->get('/no-cache')['data'],'no-cache 304 body'); self::same(2,count($calls),'no-cache always requests'); self::header($calls[1][2],'If-None-Match: nc');
    }
    private static function defaultTtlExpiresAndRevalidates(): void {
        self::identity('default-ttl-user'); $store=new ArrayHttpCacheStore(); $calls=[]; $now=1000;
        self::client([['status'=>200,'headers'=>"ETag: default\r\n",'body'=>'{"v":1}']],$calls,$store,$now)->get('/default'); self::same(1060,$store->get(self::key('/default'))['expires_at'],'default TTL is 60 seconds');
        $now=1059; self::client([],$calls,$store,$now)->get('/default'); self::same(1,count($calls),'default TTL is fresh before expiry');
        $now=1061; self::client([['status'=>304,'headers'=>'','body'=>'']],$calls,$store,$now)->get('/default'); self::same(2,count($calls),'default TTL revalidates after expiry'); self::header($calls[1][2],'If-None-Match: default');
    }
    private static function expiredEntryWithoutEtagIsDiscarded(): void {
        self::identity('no-validator-user'); $store=new ArrayHttpCacheStore(); $calls=[]; $now=1000; $store->put(self::key('/no-validator'),['etag'=>'','body'=>'{"old":true}','decode_json'=>true,'created_at'=>1,'expires_at'=>2,'cache_control'=>'max-age=1']);
        self::same(['new'=>true],self::client([['status'=>200,'headers'=>'','body'=>'{"new":true}']],$calls,$store,$now)->get('/no-validator')['data'],'ordinary GET after expired validator-less entry'); self::same(null,$store->get(self::key('/no-validator')),'validator-less entry is removed'); self::noHeader($calls[0][2],'If-None-Match:');
    }
    private static function noStoreDoesNotPersist(): void {
        self::identity('no-store-user'); $store=new ArrayHttpCacheStore(); $calls=[]; $now=1000; $store->put(self::key('/no-store'),['etag'=>'old','body'=>'[]','decode_json'=>true,'created_at'=>1,'expires_at'=>2,'cache_control'=>'max-age=1']);
        self::client([['status'=>200,'headers'=>"ETag: new\r\nCache-Control: no-store\r\n",'body'=>'[]']],$calls,$store,$now)->get('/no-store'); self::same(null,$store->get(self::key('/no-store')),'no-store removes existing entry');
        self::client([['status'=>200,'headers'=>'','body'=>'[]']],$calls,$store,$now)->get('/no-store'); self::same(2,count($calls),'no-store never persists'); self::header($calls[0][2],'If-None-Match: old'); self::noHeader($calls[1][2],'If-None-Match:');
    }
    private static function notModifiedNoStoreDoesNotPersist(): void {
        self::identity('304-no-store-user'); $store=new ArrayHttpCacheStore(); $calls=[]; $now=1000;
        self::client([['status'=>200,'headers'=>"ETag: v1\r\nCache-Control: no-cache\r\n",'body'=>'{"v":1}']],$calls,$store,$now)->get('/304-no-store');
        self::same(['v'=>1],self::client([['status'=>304,'headers'=>"Cache-Control: no-store\r\n",'body'=>'']],$calls,$store,$now)->get('/304-no-store')['data'],'304 no-store returns the revalidated response');
        self::same(null,$store->get(self::key('/304-no-store')),'304 no-store removes the cached entry');
        self::client([['status'=>200,'headers'=>'','body'=>'{"v":2}']],$calls,$store,$now)->get('/304-no-store');
        self::same(3,count($calls),'GET after 304 no-store must not use a cached response'); self::noHeader($calls[2][2],'If-None-Match:');
    }
    private static function keyIsolationAndNormalization(): void {
        $store=new ArrayHttpCacheStore(); $calls=[]; $now=1000; self::identity('user-a','pl'); self::client([['status'=>200,'headers'=>"ETag: q\r\nCache-Control: no-cache\r\n",'body'=>'[]']],$calls,$store,$now)->get('/a?b=2&a=1'); self::client([['status'=>304,'headers'=>'','body'=>'']],$calls,$store,$now)->get('/a?a=1&b=2'); self::header($calls[1][2],'If-None-Match: q');
        self::client([['status'=>200,'headers'=>"ETag: other\r\n",'body'=>'[]']],$calls,$store,$now)->get('/a?a=1&b=3'); self::noHeader($calls[2][2],'If-None-Match:'); self::identity('user-a','en'); self::client([['status'=>200,'headers'=>"ETag: lang\r\n",'body'=>'[]']],$calls,$store,$now)->get('/a?a=1&b=2'); self::noHeader($calls[3][2],'If-None-Match:'); self::identity('user-b','pl'); self::client([['status'=>200,'headers'=>'','body'=>'[]']],$calls,$store,$now)->get('/a?a=1&b=2'); self::noHeader($calls[4][2],'If-None-Match:');
    }
    private static function writesAndErrors(): void {
        self::identity('write-user'); $store=new ArrayHttpCacheStore(); $calls=[]; $now=1000; $api=self::client([['status'=>200,'headers'=>"ETag: v\r\n",'body'=>'[]'],['status'=>200,'headers'=>'','body'=>'{}'],['status'=>200,'headers'=>'','body'=>'{}'],['status'=>200,'headers'=>'','body'=>'{}'],['status'=>200,'headers'=>'','body'=>'{}']],$calls,$store,$now); $api->get('/resource'); $api->post('/resource',[]); $api->patch('/resource',[]); $api->put('/resource',[]); $api->delete('/resource'); foreach(array_slice($calls,1) as $call) self::noHeader($call[2],'If-None-Match:');
        self::identity('transport-user'); $store=new ArrayHttpCacheStore(); $calls=[]; self::client([['status'=>200,'headers'=>"ETag: stale\r\nCache-Control: max-age=0\r\n",'body'=>'{"old":1}']],$calls,$store,$now)->get('/broken'); $error=self::client([['status'=>0,'headers'=>'','body'=>'','transport_error'=>'offline']],$calls,$store,$now)->get('/broken'); self::same(false,$error['success'],'expired body must not mask transport error'); self::header($calls[1][2],'If-None-Match: stale');
    }
    private static function loginReturnsErrorBody(): void {
        self::identity('login-user'); $store=new ArrayHttpCacheStore(); $calls=[]; $now=1000;
        $api=self::client([['status'=>422,'headers'=>'','body'=>'{"error_code":"MEMBERSHIP_INACTIVE"}'],['status'=>403,'headers'=>'','body'=>'{"error_code":"ACCOUNT_DISABLED"}']],$calls,$store,$now);
        self::same('MEMBERSHIP_INACTIVE',$api->login('/consultant/auth/login',[])['error_code'] ?? null,'422 login preserves MEMBERSHIP_INACTIVE');
        self::same('ACCOUNT_DISABLED',$api->login('/consultant/auth/login',[])['error_code'] ?? null,'403 login preserves ACCOUNT_DISABLED');
    }
    private static function deleteHasNoJsonPayload(): void {
        self::identity('delete-user'); $store=new ArrayHttpCacheStore(); $calls=[]; $now=1000;
        $api=self::client([['status'=>204,'headers'=>'','body'=>''],['status'=>204,'headers'=>'','body'=>'']],$calls,$store,$now);
        $api->delete('/consultant/notes/4'); $api->delete('/consultant/comments/9');
        foreach ($calls as $call) { self::same('DELETE',$call[0],'delete request method'); self::same(null,$call[3],'delete request has no body'); self::noHeader($call[2],'Content-Type:'); }
    }
    private static function identity(string $token,string $language='pl'):void { $_COOKIE['consultant_access_token']=$token; GlobalRegistry::set('lang_code',$language); }
    private static function client(array $responses,array &$calls,ArrayHttpCacheStore $store,int &$now):ApiClient { return new ApiClient('http://test',new CookieManager(),new UserHeaderProvider(),function($method,$url,$headers,$body=null)use(&$responses,&$calls){$calls[]=[$method,$url,$headers,$body]; return array_shift($responses) ?? ['status'=>0,'headers'=>'','body'=>'','transport_error'=>'unexpected request'];},$store,function()use(&$now){return $now;}); }
    private static function key(string $endpoint):string { $parts=parse_url('http://test'.$endpoint); parse_str($parts['query']??'', $query); ksort($query); $vary=['accept-language: '.GlobalRegistry::get('lang_code')]; $userKey='token_'.substr(hash('sha256',$_COOKIE['consultant_access_token']),0,16); return 'get:'.hash('sha256',$userKey).':'.hash('sha256',json_encode(['GET','http://test'.($parts['path']??''),$query,$vary])); }
    private static function header(array $headers,string $expected):void { if(!in_array($expected,$headers,true)) throw new RuntimeException("missing $expected"); }
    private static function noHeader(array $headers,string $prefix):void { foreach($headers as $header) if(str_starts_with($header,$prefix)) throw new RuntimeException("unexpected $header"); }
    private static function same(mixed $a,mixed $b,string $message):void { if($a!==$b) throw new RuntimeException($message); }
}
