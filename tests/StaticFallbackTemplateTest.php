<?php
declare(strict_types=1);

if (!function_exists('run_process')) { require __DIR__.'/CorePackageSmokeTest.php'; }

$fallbackRoot=sys_get_temp_dir().'/fnlla-static-template-'.bin2hex(random_bytes(8));
$fallbackPublic=$fallbackRoot.'/public';
mkdir($fallbackPublic.'/emergency',0700,true);
$fallbackAutoload=dirname(__DIR__).'/vendor/autoload.php';
$fallbackRender=static function(bool $withPublic=true) use($fallbackPublic,$fallbackAutoload): string {
    $code=($withPublic?'define("PUBLIC_ROOT",'.var_export($fallbackPublic,true).');':'')
        .'require '.var_export($fallbackAutoload,true).';'
        .'echo json_encode(\Fnlla\Php\Resilience\StaticFallbackExporter::emergency("<script>untrusted</script> & \"quoted\""));';
    [$exit,$output]=run_process([PHP_BINARY,'-r',$code],dirname(__DIR__));
    assert_same(0,$exit,'Static fallback child failed.');
    return json_decode($output,true,8,JSON_THROW_ON_ERROR);
};
$fallbackLinkChecks=0;
try {
    $default=$fallbackRender();
    assert_true(str_contains($default,'We will be back shortly'),'Missing template must preserve the built-in response.');
    assert_same($default,$fallbackRender(false),'Minimal callers must work without a public-root constant.');
    $template=$fallbackPublic.'/emergency/503.html';
    file_put_contents($template,'<html><title>Synthetic brand</title><p><!-- emergency-message -->old message<!-- /emergency-message --></p></html>');
    $branded=$fallbackRender();
    assert_true(str_contains($branded,'Synthetic brand'),'Application static branding was not retained.');
    assert_true(str_contains($branded,'&lt;script&gt;untrusted&lt;/script&gt; &amp; &quot;quoted&quot;'),'Message escaping changed.');
    assert_true(!str_contains($branded,'<script>')&&!str_contains($branded,'old message'),'Template message was not safely replaced.');
    $prefix='<html><title>Synthetic boundary</title><p><!-- emergency-message -->';
    $suffix='<!-- /emergency-message --></p></html>';
    file_put_contents($template,$prefix.str_repeat('x',1048576-strlen($prefix)-strlen($suffix)).$suffix);
    $boundary=$fallbackRender();
    assert_true(str_contains($boundary,'Synthetic boundary'),'An exactly bounded valid template must render without regex limits.');
    assert_true(str_contains($boundary,'&lt;script&gt;untrusted&lt;/script&gt;'),'Boundary templates must escape messages.');
    foreach (['<html>no marker</html>','<!-- emergency-message -->missing end','<!-- /emergency-message -->missing start',
        '<!-- /emergency-message --><!-- emergency-message -->',
        '<!-- emergency-message -->a<!-- /emergency-message --><!-- emergency-message -->b<!-- /emergency-message -->',
        '<!-- emergency-message -->'.str_repeat('x',1048576).'<!-- /emergency-message -->'] as $invalid) {
        file_put_contents($template,$invalid);
        assert_same($default,$fallbackRender(),'Malformed/oversized templates must use the built-in response.');
    }
    unlink($template);
    $outside=$fallbackRoot.'/outside.html';
    file_put_contents($outside,'<title>Outside private fixture</title><!-- emergency-message -->x<!-- /emergency-message -->');
    if (@symlink($outside,$template)) {
        try {assert_same($default,$fallbackRender(),'A linked template must not be read.');$fallbackLinkChecks++;}
        finally {unlink($template);}
    }
    rmdir($fallbackPublic.'/emergency');
    mkdir($fallbackRoot.'/outside-directory');
    copy($outside,$fallbackRoot.'/outside-directory/503.html');
    if (@symlink($fallbackRoot.'/outside-directory',$fallbackPublic.'/emergency')) {
        try {assert_same($default,$fallbackRender(),'A linked template directory must not be read.');$fallbackLinkChecks++;}
        finally {unlink($fallbackPublic.'/emergency');}
    }
    echo 'Static fallback templates: branding, escaped message, minimal bootstrap, bounded malformed fallback; symlink cases verified '.$fallbackLinkChecks.'/2.'.PHP_EOL;
} finally {
    assert_same(realpath(sys_get_temp_dir()),realpath(dirname($fallbackRoot)),'Fixture escaped the temporary parent.');
    remove_directory($fallbackRoot);
}
