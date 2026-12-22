"""Exercise the browser diagnostic control against the pinned PHP 8.6 image."""
import pathlib
import subprocess
import sys

root = pathlib.Path(sys.argv[1])
src=pathlib.Path('tests/compat/browser-bootstrap.php').read_text().split('$mode = getenv(')[0]
assert 'set_error_handler' in src and '$coreDeprecations' in src
src+=r'''
if (count($baseline)!==2) throw new Exception('Expected two independently reproduced deprecations');
$handler=set_error_handler(function () {});
restore_error_handler();
foreach ($baseline as [$file,$line,$message]) {
    $handler(E_DEPRECATED,$message,$file,$line);
    $handler(E_DEPRECATED,$message,'/var/www/html/wp-content/plugins/gigpress/'.basename($file),$line);
    $handler(E_WARNING,$message,$file,$line);
    $handler(E_DEPRECATED,$message,$file,$line+1);
    $handler(E_DEPRECATED,$message.' (unmatched)',$file,$line);
}
if(count($errors)!==8 || count($coreDeprecations)!==2) throw new Exception('Error classification mismatch');
echo "PASS: two matched core deprecations reported, eight other diagnostics still fail\n";
'''
(root/'control-check.php').write_text(src)
subprocess.run(['docker','run','--rm','--pull','never','--network','none','-v',str(root/'wordpress-7.0.9.tar.gz')+':/core.tar.gz:ro','-v',str(root/'control-check.php')+':/control-check.php:ro','--entrypoint','sh',sys.argv[2],'-ec','tar xzf /core.tar.gz -C /var/www/html --strip-components=1 wordpress/wp-includes && php /control-check.php'],check=True)
