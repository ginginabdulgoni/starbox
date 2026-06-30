<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    private array $fields = [
        'company_name' => 'Company Name',
        'app_name' => 'App Name',
        'timezone' => 'Timezone',
        'country' => 'Country',
        'address_company' => 'Company Address',
        'slogan' => 'Slogan',
        'logo' => 'Logo',
        'favicon' => 'Favicon',
        'logo_dark_sm' => 'Logo Dark Small',
        'logo_dark_lg' => 'Logo Dark Large',
        'logo_light_sm' => 'Logo Light Small',
        'logo_light_lg' => 'Logo Light Large',
        'manual_topup_instructions' => 'Manual Topup Instructions',
        'support_email' => 'Support Email',
        'support_email_secondary' => 'Support Email Secondary',
        'support_whatsapp' => 'Support WhatsApp',
        'support_phone' => 'Support Phone',
        'support_facebook' => 'Support Facebook',
        'support_instagram' => 'Support Instagram',
    ];

    public function index()
    {
        $settings = Setting::query()
            ->whereIn('key', array_keys($this->fields))
            ->pluck('value', 'key');

        return view('settings.index', [
            'fields' => $this->fields,
            'settings' => $settings,
            'timezones' => timezone_identifiers_list(),
        ]);
    }

    public function store(Request $request)
    {
        foreach ($this->fields as $key => $label) {
            $value = null;

            if (str_contains($key, 'logo') || str_contains($key, 'favicon')) {
                if ($request->hasFile($key)) {
                    $path = $request->file($key)->store('settings', 'public');
                    $value = $path;
                } else {
                    continue;
                }
            } else {
                $value = $request->input($key);
            }

            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            Cache::forget("setting_{$key}");
        }

        return redirect()->route('settings.index')->with('status', 'Settings updated.');
    }
}
