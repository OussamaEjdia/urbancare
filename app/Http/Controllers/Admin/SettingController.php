<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = SystemSetting::query()->orderBy('group')->orderBy('id')->get();
        $auditLogs = AuditLog::query()->with('user')->latest('created_at')->limit(25)->get();

        $mailStatus = [
            'mailer' => config('mail.default'),
            'host' => config('mail.mailers.smtp.host'),
            'port' => config('mail.mailers.smtp.port'),
            'from' => config('mail.from.address'),
            'queue' => config('queue.default'),
        ];

        return view('admin.settings.index', compact('settings', 'auditLogs', 'mailStatus'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform_name' => ['required', 'string', 'min:2', 'max:80'],
            'platform_tagline' => ['required', 'string', 'min:4', 'max:180'],
            'support_email' => ['required', 'email', 'max:150'],
            'default_map_lat' => ['required', 'numeric', 'between:20.0,36.5'],
            'default_map_lng' => ['required', 'numeric', 'between:-17.5,-0.5'],
            'default_map_zoom' => ['required', 'integer', 'between:4,15'],
            'max_upload_mb' => ['required', 'integer', 'between:1,20'],
            'max_images_per_report' => ['required', 'integer', 'between:1,10'],
            'allow_public_registration' => ['nullable', 'boolean'],
            'allow_department_claim' => ['nullable', 'boolean'],
        ]);

        SystemSetting::setValue('platform_name', $validated['platform_name'], 'general', 'string', 'Nom de la plateforme');
        SystemSetting::setValue('platform_tagline', $validated['platform_tagline'], 'general', 'string', 'Slogan officiel');
        SystemSetting::setValue('support_email', $validated['support_email'], 'general', 'string', 'Email de support municipal');
        SystemSetting::setValue('default_map_lat', $validated['default_map_lat'], 'map', 'string', 'Latitude initiale de la carte (Maroc)');
        SystemSetting::setValue('default_map_lng', $validated['default_map_lng'], 'map', 'string', 'Longitude initiale de la carte (Maroc)');
        SystemSetting::setValue('default_map_zoom', $validated['default_map_zoom'], 'map', 'integer', 'Zoom initial de la carte');
        SystemSetting::setValue('max_upload_mb', $validated['max_upload_mb'], 'uploads', 'integer', 'Taille maximale par image (Mo)');
        SystemSetting::setValue('max_images_per_report', $validated['max_images_per_report'], 'uploads', 'integer', 'Nombre maximum de photos par signalement');
        SystemSetting::setValue('allow_public_registration', $request->boolean('allow_public_registration'), 'security', 'boolean', 'Autoriser l’inscription citoyenne');
        SystemSetting::setValue('allow_department_claim', $request->boolean('allow_department_claim'), 'workflow', 'boolean', 'Permettre aux agents de prendre en charge les signalements de leur service');

        AuditLog::record('admin.settings_updated', null, ['updated_by' => $request->user()->email], $request->user(), $request);

        return back()->with('success', __('Les paramètres système ont été enregistrés.'));
    }
}
