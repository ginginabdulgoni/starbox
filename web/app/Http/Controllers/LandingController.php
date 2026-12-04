<?php

namespace App\Http\Controllers;

use App\Models\AppRelease;
use App\Models\Package;
use App\Support\CommunityStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LandingController extends Controller
{
    public function __invoke(Request $request)
    {
        $packages = Package::query()
            ->where('is_active', true)
            ->orderBy('price')
            ->get();

        $release = AppRelease::query()
            ->latest()
            ->first();

        $downloads = collect([
            'mac' => [
                'label' => 'macOS (Universal)',
                'icon' => '',
                'url' => $this->fileUrl($release?->mac_path),
            ],
            'linux' => [
                'label' => 'Linux',
                'icon' => '🐧',
                'url' => $this->fileUrl($release?->linux_path),
            ],
            'windows' => [
                'label' => 'Windows',
                'icon' => '🪟',
                'url' => $this->fileUrl($release?->windows_path),
            ],
        ]);

        $services = collect([
            ['key' => 'wa', 'name' => 'WhatsApp', 'url' => 'https://web.whatsapp.com', 'icon' => 'wa-icon.png'],
            ['key' => 'telegram', 'name' => 'Telegram', 'url' => 'https://web.telegram.org/k/', 'icon' => 'telegram-icon.webp'],
            ['key' => 'discord', 'name' => 'Discord', 'url' => 'https://discord.com/app', 'icon' => 'starbox.png'],
            ['key' => 'slack', 'name' => 'Slack', 'url' => 'https://app.slack.com', 'icon' => 'starbox.png'],
            ['key' => 'messenger', 'name' => 'Messenger', 'url' => 'https://www.messenger.com', 'icon' => 'starbox.png'],
            ['key' => 'line', 'name' => 'LINE', 'url' => 'https://web.line.me', 'icon' => 'starbox.png'],
            ['key' => 'microsoft_teams', 'name' => 'Microsoft Teams', 'url' => 'https://teams.microsoft.com', 'icon' => 'starbox.png'],
            ['key' => 'shopee', 'name' => 'Shopee', 'url' => 'https://shopee.co.id/buyer/login', 'icon' => 'shopee-icon.png'],
            ['key' => 'shopee_affiliate', 'name' => 'Shopee Affiliate', 'url' => 'https://affiliate.shopee.co.id', 'icon' => 'starbox.png'],
            ['key' => 'tokopedia', 'name' => 'Tokopedia', 'url' => 'https://www.tokopedia.com', 'icon' => 'starbox.png'],
            ['key' => 'tokopedia_seller', 'name' => 'Tokopedia Seller', 'url' => 'https://seller.tokopedia.com', 'icon' => 'starbox.png'],
            ['key' => 'bukalapak', 'name' => 'Bukalapak', 'url' => 'https://www.bukalapak.com', 'icon' => 'starbox.png'],
            ['key' => 'lazada', 'name' => 'Lazada', 'url' => 'https://www.lazada.co.id', 'icon' => 'starbox.png'],
            ['key' => 'blibli', 'name' => 'Blibli', 'url' => 'https://www.blibli.com', 'icon' => 'starbox.png'],
            ['key' => 'tiktok', 'name' => 'TikTok', 'url' => 'https://www.tiktok.com/login', 'icon' => 'starbox.png'],
            ['key' => 'tiktok_affiliate', 'name' => 'TikTok Affiliate', 'url' => 'https://affiliate.tiktok.com', 'icon' => 'starbox.png'],
            ['key' => 'youtube', 'name' => 'YouTube', 'url' => 'https://www.youtube.com', 'icon' => 'starbox.png'],
            ['key' => 'youtube_studio', 'name' => 'YouTube Studio', 'url' => 'https://studio.youtube.com', 'icon' => 'starbox.png'],
            ['key' => 'facebook', 'name' => 'Facebook', 'url' => 'https://www.facebook.com', 'icon' => 'starbox.png'],
            ['key' => 'facebook_pages', 'name' => 'Facebook Pages', 'url' => 'https://business.facebook.com/latest/home', 'icon' => 'starbox.png'],
            ['key' => 'instagram', 'name' => 'Instagram', 'url' => 'https://www.instagram.com', 'icon' => 'starbox.png'],
            ['key' => 'twitter_x', 'name' => 'Twitter / X', 'url' => 'https://x.com', 'icon' => 'starbox.png'],
            ['key' => 'threads', 'name' => 'Threads', 'url' => 'https://www.threads.net', 'icon' => 'starbox.png'],
            ['key' => 'pinterest', 'name' => 'Pinterest', 'url' => 'https://www.pinterest.com', 'icon' => 'starbox.png'],
            ['key' => 'linkedin', 'name' => 'LinkedIn', 'url' => 'https://www.linkedin.com', 'icon' => 'starbox.png'],
            ['key' => 'snapchat', 'name' => 'Snapchat', 'url' => 'https://web.snapchat.com', 'icon' => 'starbox.png'],
            ['key' => 'reddit', 'name' => 'Reddit', 'url' => 'https://www.reddit.com', 'icon' => 'starbox.png'],
            ['key' => 'github', 'name' => 'GitHub', 'url' => 'https://github.com', 'icon' => 'starbox.png'],
            ['key' => 'gitlab', 'name' => 'GitLab', 'url' => 'https://gitlab.com', 'icon' => 'starbox.png'],
            ['key' => 'bitbucket', 'name' => 'Bitbucket', 'url' => 'https://bitbucket.org', 'icon' => 'starbox.png'],
            ['key' => 'stackoverflow', 'name' => 'Stack Overflow', 'url' => 'https://stackoverflow.com', 'icon' => 'starbox.png'],
            ['key' => 'dockerhub', 'name' => 'Docker Hub', 'url' => 'https://hub.docker.com', 'icon' => 'starbox.png'],
            ['key' => 'cloudflare', 'name' => 'Cloudflare', 'url' => 'https://dash.cloudflare.com', 'icon' => 'starbox.png'],
            ['key' => 'vercel', 'name' => 'Vercel', 'url' => 'https://vercel.com', 'icon' => 'starbox.png'],
            ['key' => 'netlify', 'name' => 'Netlify', 'url' => 'https://app.netlify.com', 'icon' => 'starbox.png'],
            ['key' => 'firebase', 'name' => 'Firebase Console', 'url' => 'https://console.firebase.google.com', 'icon' => 'starbox.png'],
            ['key' => 'aws', 'name' => 'AWS Console', 'url' => 'https://aws.amazon.com/console', 'icon' => 'starbox.png'],
            ['key' => 'digitalocean', 'name' => 'DigitalOcean', 'url' => 'https://cloud.digitalocean.com', 'icon' => 'starbox.png'],
            ['key' => 'jenkins', 'name' => 'Jenkins', 'url' => 'https://www.jenkins.io', 'icon' => 'starbox.png'],
            ['key' => 'portainer', 'name' => 'Portainer', 'url' => 'https://www.portainer.io', 'icon' => 'starbox.png'],
            ['key' => 'grafana', 'name' => 'Grafana', 'url' => 'https://grafana.com', 'icon' => 'starbox.png'],
            ['key' => 'phpmyadmin', 'name' => 'phpMyAdmin', 'url' => 'https://www.phpmyadmin.net', 'icon' => 'starbox.png'],
            ['key' => 'notion', 'name' => 'Notion', 'url' => 'https://www.notion.so', 'icon' => 'starbox.png'],
            ['key' => 'clickup', 'name' => 'ClickUp', 'url' => 'https://app.clickup.com', 'icon' => 'starbox.png'],
            ['key' => 'monday', 'name' => 'Monday.com', 'url' => 'https://monday.com', 'icon' => 'starbox.png'],
            ['key' => 'asana', 'name' => 'Asana', 'url' => 'https://app.asana.com', 'icon' => 'starbox.png'],
            ['key' => 'trello', 'name' => 'Trello', 'url' => 'https://trello.com', 'icon' => 'starbox.png'],
            ['key' => 'airtable', 'name' => 'Airtable', 'url' => 'https://airtable.com', 'icon' => 'starbox.png'],
            ['key' => 'google_docs', 'name' => 'Google Docs', 'url' => 'https://docs.google.com/document/u/0/', 'icon' => 'starbox.png'],
            ['key' => 'google_sheets', 'name' => 'Google Sheets', 'url' => 'https://docs.google.com/spreadsheets/u/0/', 'icon' => 'starbox.png'],
            ['key' => 'google_slides', 'name' => 'Google Slides', 'url' => 'https://docs.google.com/presentation/u/0/', 'icon' => 'starbox.png'],
            ['key' => 'office_word', 'name' => 'Microsoft Word (Online)', 'url' => 'https://www.office.com/launch/word', 'icon' => 'starbox.png'],
            ['key' => 'office_excel', 'name' => 'Microsoft Excel (Online)', 'url' => 'https://www.office.com/launch/excel', 'icon' => 'starbox.png'],
            ['key' => 'office_powerpoint', 'name' => 'Microsoft PowerPoint (Online)', 'url' => 'https://www.office.com/launch/powerpoint', 'icon' => 'starbox.png'],
            ['key' => 'dropbox_paper', 'name' => 'Dropbox Paper', 'url' => 'https://paper.dropbox.com', 'icon' => 'starbox.png'],
            ['key' => 'zoho_writer', 'name' => 'Zoho Writer', 'url' => 'https://writer.zoho.com', 'icon' => 'starbox.png'],
            ['key' => 'zoho_sheet', 'name' => 'Zoho Sheet', 'url' => 'https://sheet.zoho.com', 'icon' => 'starbox.png'],
            ['key' => 'obsidian', 'name' => 'Obsidian Publish', 'url' => 'https://publish.obsidian.md', 'icon' => 'starbox.png'],
            ['key' => 'evernote', 'name' => 'Evernote', 'url' => 'https://www.evernote.com/Login.action', 'icon' => 'starbox.png'],
            ['key' => 'miro', 'name' => 'Miro', 'url' => 'https://miro.com/app/dashboard', 'icon' => 'starbox.png'],
            ['key' => 'figma', 'name' => 'Figma', 'url' => 'https://www.figma.com', 'icon' => 'starbox.png'],
            ['key' => 'google_drive', 'name' => 'Google Drive', 'url' => 'https://drive.google.com', 'icon' => 'starbox.png'],
            ['key' => 'google_calendar', 'name' => 'Google Calendar', 'url' => 'https://calendar.google.com', 'icon' => 'starbox.png'],
            ['key' => 'google_meet', 'name' => 'Google Meet', 'url' => 'https://meet.google.com', 'icon' => 'starbox.png'],
            ['key' => 'zoom', 'name' => 'Zoom', 'url' => 'https://app.zoom.us', 'icon' => 'starbox.png'],
            ['key' => 'dropbox', 'name' => 'Dropbox', 'url' => 'https://www.dropbox.com', 'icon' => 'starbox.png'],
            ['key' => 'onedrive', 'name' => 'OneDrive', 'url' => 'https://onedrive.live.com', 'icon' => 'starbox.png'],
            ['key' => 'wetransfer', 'name' => 'WeTransfer', 'url' => 'https://wetransfer.com', 'icon' => 'starbox.png'],
            ['key' => 'mega', 'name' => 'Mega', 'url' => 'https://mega.nz', 'icon' => 'starbox.png'],
            ['key' => 'google_analytics', 'name' => 'Google Analytics', 'url' => 'https://analytics.google.com', 'icon' => 'starbox.png'],
            ['key' => 'meta_business', 'name' => 'Meta Business Suite', 'url' => 'https://business.facebook.com', 'icon' => 'starbox.png'],
            ['key' => 'mailchimp', 'name' => 'Mailchimp', 'url' => 'https://mailchimp.com', 'icon' => 'starbox.png'],
            ['key' => 'buffer', 'name' => 'Buffer', 'url' => 'https://buffer.com', 'icon' => 'starbox.png'],
            ['key' => 'hootsuite', 'name' => 'Hootsuite', 'url' => 'https://www.hootsuite.com', 'icon' => 'starbox.png'],
            ['key' => 'ahrefs', 'name' => 'Ahrefs', 'url' => 'https://ahrefs.com', 'icon' => 'starbox.png'],
            ['key' => 'activecampaign', 'name' => 'ActiveCampaign', 'url' => 'https://www.activecampaign.com/login', 'icon' => 'starbox.png'],
            ['key' => 'canva', 'name' => 'Canva', 'url' => 'https://www.canva.com', 'icon' => 'starbox.png'],
            ['key' => 'fotor', 'name' => 'Fotor', 'url' => 'https://www.fotor.com', 'icon' => 'starbox.png'],
            ['key' => 'pixlr', 'name' => 'Pixlr', 'url' => 'https://pixlr.com', 'icon' => 'starbox.png'],
            ['key' => 'removebg', 'name' => 'Remove.bg', 'url' => 'https://www.remove.bg', 'icon' => 'starbox.png'],
            ['key' => 'photopea', 'name' => 'Photopea', 'url' => 'https://www.photopea.com', 'icon' => 'starbox.png'],
            ['key' => 'capcut', 'name' => 'CapCut Web', 'url' => 'https://www.capcut.com', 'icon' => 'starbox.png'],
            ['key' => 'adobe_express', 'name' => 'Adobe Express', 'url' => 'https://www.adobe.com/express', 'icon' => 'starbox.png'],
            ['key' => 'uptimerobot', 'name' => 'UptimeRobot', 'url' => 'https://uptimerobot.com', 'icon' => 'starbox.png'],
            ['key' => 'patch', 'name' => 'Patch', 'url' => 'https://patch.com', 'icon' => 'starbox.png'],
            ['key' => 'android', 'name' => 'Android Emulator', 'url' => 'android-emulator.html', 'icon' => 'android-icon.png', 'is_local' => true],
        ]);

        $services = $services->map(function ($service) {
            if (! empty($service['is_local'])) {
                $service['icon_url'] = asset('images/services/'.$service['icon']);

                return $service;
            }

            $url = $service['url'] ?? '';
            $service['icon_url'] = $url
                ? 'https://www.google.com/s2/favicons?sz=64&domain_url='.urlencode($url)
                : asset('images/starbox.png');

            return $service;
        });

        $serviceSlides = $services
            ->chunk(12)
            ->map(function ($chunk) {
                $chunk = $chunk->values();
                $mid = (int) ceil($chunk->count() / 2);

                return [
                    'top' => $chunk->slice(0, $mid)->values(),
                    'bottom' => $chunk->slice($mid)->values(),
                ];
            });

        $communityStats = CommunityStats::get();

        return view('welcome', compact('packages', 'release', 'downloads', 'serviceSlides', 'communityStats'));
    }

    public function archive()
    {
        $releases = AppRelease::query()->latest()->paginate(12);

        return view('releases.archive', compact('releases'));
    }

    private function fileUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $trimmed = ltrim($path, '/');

        if (Str::startsWith($trimmed, ['http://', 'https://'])) {
            return $path;
        }

        if (Str::startsWith($trimmed, 'storage/')) {
            return asset($trimmed);
        }

        return Storage::disk('public')->url($trimmed);
    }
}
