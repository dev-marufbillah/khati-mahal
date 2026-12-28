<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * TEMPORARY diagnostic endpoint for the Cloudinary rollout.
 *
 * Vercel gives us no shell, so this route is how the media disk gets verified
 * from outside: it is disabled unless MEDIA_TOOL_TOKEN is set, and every call
 * must carry that token. It is deleted again once the rollout is confirmed.
 */
class MediaToolController extends Controller
{
    public function selftest(string $token): JsonResponse
    {
        $this->guard($token);

        $steps = [];
        $path = 'media-selftest/'.now()->format('Ymd').'-'.Str::lower(Str::random(8)).'.png';

        try {
            $disk = Storage::disk('cloudinary');
            $steps['driver'] = config('filesystems.disks.cloudinary.cloud_name') !== '' ? 'configured' : 'missing cloud name';

            $image = imagecreatetruecolor(8, 8);
            imagefill($image, 0, 0, imagecolorallocate($image, 200, 30, 30));
            ob_start();
            imagepng($image);
            $bytes = (string) ob_get_clean();
            imagedestroy($image);

            $steps['put'] = $disk->put($path, $bytes) ? 'ok' : 'returned false';
            $steps['url'] = $disk->url($path);
            $steps['exists'] = $disk->exists($path) ? 'yes' : 'no';

            $head = Http::timeout(30)->head($steps['url']);
            $steps['http_status'] = $head->status();
            $steps['content_type'] = $head->header('Content-Type');
            $steps['read_bytes'] = strlen((string) $disk->get($path));
            $steps['delete'] = $disk->delete($path) ? 'ok' : 'returned false';
            $steps['exists_after_delete'] = $disk->exists($path) ? 'yes' : 'no';
            $steps['verdict'] = ($steps['http_status'] === 200 && $steps['exists'] === 'yes') ? 'PASS' : 'CHECK';
        } catch (Throwable $e) {
            $steps['error'] = get_class($e).': '.$e->getMessage();
            $steps['verdict'] = 'FAIL';
        }

        return response()->json($steps, $steps['verdict'] === 'FAIL' ? 500 : 200);
    }

    public function sync(string $token): Response
    {
        $this->guard($token);

        try {
            return $this->runSync();
        } catch (Throwable $e) {
            return $this->error($e);
        }
    }

    private function runSync(): Response
    {

        $limit = max(0, (int) request('limit', 0));
        $options = [];

        if ($limit > 0) {
            $options['--limit'] = $limit;
        }

        if (request()->boolean('force')) {
            $options['--force'] = true;
        }

        Artisan::call('media:cloudinary-sync', $options);

        return response('<pre>'.e(Artisan::output()).'</pre>')->header('Content-Type', 'text/html');
    }

    /** Exercises the real admin upload path: GD -> WebP sizes -> media disk. */
    public function imagetest(string $token): JsonResponse
    {
        $this->guard($token);

        $steps = [];

        try {
            $tmp = tempnam(sys_get_temp_dir(), 'km').'.png';
            $img = imagecreatetruecolor(900, 900);
            imagefill($img, 0, 0, imagecolorallocate($img, 20, 120, 90));
            imagepng($img, $tmp);
            imagedestroy($img);

            $uploaded = new \Illuminate\Http\UploadedFile($tmp, 'probe.png', 'image/png', null, true);
            $processor = app(\App\Domain\Catalog\Services\ImageProcessor::class);
            $result = $processor->store($uploaded, 'products');

            $steps['stored_paths'] = $result['sizes'];
            $steps['width_x_height'] = $result['width'].'x'.$result['height'];

            $disk = \Illuminate\Support\Facades\Storage::disk(config('hellosquare.media_disk'));

            foreach ($result['sizes'] as $name => $path) {
                $url = $disk->url($path);
                $steps['http_'.$name] = \Illuminate\Support\Facades\Http::timeout(30)->head($url)->status();
                $steps['url_'.$name] = $url;
                $steps['exists_'.$name] = $disk->exists($path) ? 'yes' : 'no';
            }

            $disk->delete(array_values($result['sizes']));
            $steps['verdict'] = 'PASS';
        } catch (Throwable $e) {
            $steps['error'] = get_class($e).': '.$e->getMessage();
            $steps['verdict'] = 'FAIL';
        }

        return response()->json($steps, $steps['verdict'] === 'FAIL' ? 500 : 200);
    }

    public function audit(string $token): Response
    {
        $this->guard($token);

        try {
            Artisan::call('media:audit', ['--json' => true]);

            return response('<pre>'.e(Artisan::output()).'</pre>')->header('Content-Type', 'text/html');
        } catch (Throwable $e) {
            return $this->error($e);
        }
    }

    private function error(Throwable $e): Response
    {
        return response('<pre>'.e(get_class($e).': '.$e->getMessage()."\n\n".$e->getFile().':'.$e->getLine()).'</pre>')
            ->header('Content-Type', 'text/html')
            ->setStatusCode(200);
    }

    private function guard(string $token): void
    {
        $expected = (string) env('MEDIA_TOOL_TOKEN', '');

        abort_if($expected === '' || ! hash_equals($expected, $token), 404);
    }
}
