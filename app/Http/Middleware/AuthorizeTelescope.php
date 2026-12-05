<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Telescope\Telescope;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeTelescope
{
    /**
     * Open Telescope only via /telescope/{master_password}.
     * After unlock, the session may continue using /telescope.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $masterPassword = (string) config('telescope.master_password');
        $path = trim((string) config('telescope.path', 'telescope'), '/');

        if ($masterPassword !== '' && $this->isMasterPasswordUrl($request, $path, $masterPassword)) {
            $request->session()->put('telescope_unlocked', true);

            return redirect('/'.$path);
        }

        if (Telescope::check($request)) {
            return $next($request);
        }

        abort(403, 'Telescope access denied.');
    }

    private function isMasterPasswordUrl(Request $request, string $path, string $masterPassword): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        $segment = (string) $request->segment(substr_count($path, '/') + 2);

        return hash_equals($masterPassword, $segment)
            && $request->is($path.'/'.$masterPassword);
    }
}
