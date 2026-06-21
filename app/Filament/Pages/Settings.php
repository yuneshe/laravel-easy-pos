<?php

namespace App\Filament\Pages;

use Filament\Schemas\Schema;
use Filament\Pages\Page;
use App\Models\Setting;
use App\Services\SyncService;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class Settings extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.settings';

    public array $settings = [];

    public ?string $syncStatus = null;

    public ?string $lastSyncTime = null;

    public array $backups = [];

    public function mount(): void
    {
        $this->settings = Setting::pluck('value', 'key')->toArray();
        $this->settings['currency_symbol'] = $this->settings['currency_symbol'] ?? '$';

        // Load sync status
        $this->syncStatus = $this->settings['sync_status'] ?? null;
        $this->lastSyncTime = $this->settings['last_sync_at'] ?? null;

        // Load backups
        $backupDir = storage_path('app/backups');
        $this->backups = [];
        if (File::exists($backupDir)) {
            $files = File::files($backupDir);
            if (!empty($files)) {
                $this->backups = array_map(fn($f) => $f->getFilename(), $files);
                rsort($this->backups);
            }
        }
    }

    public function save(): void
    {
        foreach ($this->settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Notification::make()
                ->title('Settings Saved')
                ->success()
                ->send();

        session()->flash('success', 'Settings updated');
    }

    public function testSyncConnection(): void
    {
        $sync = new SyncService();
        $result = $sync->testConnection();

        if ($result['success']) {
            Setting::updateOrCreate(['key' => 'sync_status'], ['value' => 'connected']);
            $this->syncStatus = 'connected';
            session()->flash('success', $result['message']);
        } else {
            Setting::updateOrCreate(['key' => 'sync_status'], ['value' => 'disconnected']);
            $this->syncStatus = 'disconnected';
            session()->flash('error', 'Connection failed: ' . $result['message']);
        }
    }

    public function triggerManualSync(): void
    {
        $sync = new SyncService();
        $result = $sync->syncAll();

        if ($result['success']) {
            $this->lastSyncTime = $this->settings['last_sync_at'] ?? now()->toDateTimeString();
            $r = $result['results'];
            session()->flash('success', "Synced: {$r['orders']} orders, {$r['products']} products, {$r['inventory']} inventory");
        } else {
            session()->flash('error', $result['message']);
        }
    }

    public function loadBackups(): void
    {
        $backupDir = storage_path('app/backups');
        $this->backups = [];
        if (File::exists($backupDir)) {
            $files = File::files($backupDir);
            if (!empty($files)) {
                $this->backups = array_map(fn($f) => $f->getFilename(), $files);
                rsort($this->backups);
            }
        }
    }

    public function createBackup(): void
    {
        try {
            // Get data
            $orders = \App\Models\Order::with('items', 'payments', 'customer')->get()->toArray();
            $products = \App\Models\Product::all()->toArray();
            $settings = \App\Models\Setting::pluck('value', 'key')->toArray();

            $backupData = [
                'version' => '1.0',
                'created_at' => now()->toDateTimeString(),
                'orders' => $orders,
                'products' => $products,
                'settings' => $settings,
            ];

            $json = json_encode($backupData, JSON_PRETTY_PRINT);
            $filename = 'backup-' . date('Y-m-d-His') . '.json';
            $path = storage_path('app/backups/' . $filename);

            // Ensure directory exists
            if (!File::exists(storage_path('app/backups'))) {
                File::makeDirectory(storage_path('app/backups'), 0755, true);
            }

            File::put($path, $json);

            // Refresh backups list
            $backupDir = storage_path('app/backups');
            if (File::exists($backupDir)) {
                $files = File::files($backupDir);
                $this->backups = array_map(fn($f) => $f->getFilename(), $files);
                rsort($this->backups);
            }

            // Force Livewire to refresh
            $this->dispatch('$refresh');

            Notification::make()
                ->title('Backup Created')
                ->body('File: ' . $filename)
                ->success()
                ->send();

            $this->loadBackups();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Backup Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function restoreBackup(string $filename): void
    {
        try {
            $path = storage_path('app/backups/' . $filename);

            if (!File::exists($path)) {
                Notification::make()
                    ->title('Backup file not found')
                    ->danger()
                    ->send();
                return;
            }

            $json = File::get($path);
            $data = json_decode($json, true);

            if (!$data) {
                Notification::make()
                    ->title('Invalid backup file')
                    ->danger()
                    ->send();
                return;
            }

            $imported = ['orders' => 0, 'products' => 0, 'settings' => 0];

            // Restore products
            foreach ($data['products'] ?? [] as $product) {
                \App\Models\Product::updateOrCreate(
                    ['id' => $product['id']],
                    $product
                );
                $imported['products']++;
            }

            // Restore settings
            foreach ($data['settings'] ?? [] as $key => $value) {
                \App\Models\Setting::updateOrCreate(['key' => $key], ['value' => $value]);
                $imported['settings']++;
            }

            session()->flash('success', "Restored: {$imported['products']} products, {$imported['settings']} settings");

            Notification::make()
                ->title('Restore Complete')
                ->body("{$imported['products']} products, {$imported['settings']} settings restored")
                ->success()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Restore Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('settings.site_name')
                ->label('Site Name')
                ->required(),
            TextInput::make('settings.site_email')
                ->label('Email')
                ->email(),
            Textarea::make('settings.site_description')
                ->label('Description'),
            TextInput::make('settings.currency_symbol')
                ->default('$')
                ->label('Currency symbol'),
            // Sync settings
            TextInput::make('settings.sync_enabled')
                ->label('Enable Sync (true/false)')
                ->helperText('Set to "true" to enable synchronization'),
            TextInput::make('settings.sync_url')
                ->label('Sync Server URL')
                ->placeholder('https://your-server.com/api')
                ->url(),
            TextInput::make('settings.sync_api_key')
                ->label('API Key')
                ->password()
                ->hint('Secret key for authentication'),
        ]);
    }
}