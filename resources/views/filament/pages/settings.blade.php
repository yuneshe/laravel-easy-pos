<x-filament::page>
	<form wire:submit="save">
		{{ $this->form }}
        @if (session()->has('success'))
            <div class="mt-4 p-3 rounded bg-green-500/10 text-green-600">{{ session('success') }}</div>
        @endif
        @if (session()->has('error'))
            <div class="mt-4 p-3 rounded bg-red-500/10 text-red-600">{{ session('error') }}</div>
        @endif
        <x-filament::button size="sm mt-5" wire:click='save'>
            Save
        </x-filament::button>
        @if(auth()->user()->hasRole('Owner') || auth()->user()->hasRole('Manager'))
        <x-filament::button size="sm mt-5 ml-2" wire:click='testSyncConnection' color="gray">
            Test Sync
        </x-filament::button>
        @endif
	</form>

    @if(auth()->user()->hasRole('Owner') || auth()->user()->hasRole('Manager'))
    <div class="mt-4 p-3 bg-gray-100 rounded">
        <p class="text-sm"><strong>Sync Status:</strong> {{ $syncStatus ?? 'not configured' }}</p>
        <p class="text-sm"><strong>Last Sync:</strong> {{ $lastSyncTime ?? 'never' }}</p>
    </div>
    @endif

    @if(auth()->user()->hasRole('Owner') || auth()->user()->hasRole('Manager'))
    <div class="mt-8 pt-6 border-t border-gray-200">
        <h3 class="text-lg font-semibold mb-4">Backup & Restore</h3>

        <p class="text-xs text-gray-500 mb-3">Storage path: storage/app/backups/</p>

        <div class="flex gap-3 mb-6">
            <x-filament::button wire:click='createBackup' color="gray">
                Create Backup
            </x-filament::button>
            <x-filament::button wire:click='loadBackups' color="gray" outline>
                Refresh List
            </x-filament::button>
            <x-filament::button wire:click='triggerManualSync' color="warning">
                Sync Now
            </x-filament::button>
        </div>

        @if(is_array($backups) && count($backups) > 0)
        <div class="mt-4">
            <h4 class="font-medium mb-2">Available Backups ({{ count($backups) }})</h4>
            <ul class="space-y-2">
                @foreach($backups as $backup)
                <li class="flex items-center justify-between p-2 bg-gray-50 rounded">
                    <span class="text-sm">{{ $backup }}</span>
                    <button type="button" wire:click="restoreBackup('{{ $backup }}')" class="text-xs px-2 py-1 bg-red-500 text-white rounded hover:bg-red-600">
                        Restore
                    </button>
                </li>
                @endforeach
            </ul>
        </div>
        @else
        <p class="text-sm text-gray-500 mt-4">No backups found. Click "Create Backup" to create one.</p>
        @endif
    </div>
    @endif

</x-filament::page>