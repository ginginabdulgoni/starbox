<?php

namespace App\Http\Controllers;

use App\Services\SystemUpdateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class SystemUpdateController extends Controller
{
    public function index(SystemUpdateService $updates): View
    {
        try {
            $repository = $updates->information();
            $error = null;
        } catch (Throwable $exception) {
            report($exception);
            $repository = null;
            $error = $exception->getMessage();
        }

        return view('system-update.index', compact('repository', 'error'));
    }

    public function update(SystemUpdateService $updates): RedirectResponse
    {
        try {
            $output = $updates->pull();

            Log::info('System update completed', [
                'user_id' => auth()->id(),
                'output' => $output,
            ]);

            return redirect()
                ->route('system-update.index')
                ->with('success', 'System berhasil diperbarui dari GitHub.')
                ->with('update_output', $output);
        } catch (RuntimeException $exception) {
            Log::warning('System update rejected or failed', [
                'user_id' => auth()->id(),
                'message' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('system-update.index')
                ->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('system-update.index')
                ->with('error', 'Update gagal dijalankan. Periksa log aplikasi untuk detailnya.');
        }
    }
}
