<?php

use Livewire\Attributes\Layout;
use Livewire\Component;

// Pantalla genérica para los módulos aún no implementados.
// El diseño de referencia de cada uno está en "Panel Veterinario v2.dc.html".
new #[Layout('layouts::admin')] class extends Component {
    public array $modulo = [];

    public function mount(): void
    {
        $id = str(request()->route()->getName())->after('admin.')->toString();
        $this->modulo = collect(config('clinica.menu'))->flatten(1)->firstWhere('id', $id) ?? ['id' => $id, 'label' => ucfirst($id)];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-ui.card class="rounded-xl">
        <h2 class="text-lg font-semibold">{{ $modulo['label'] }}</h2>
        <x-ui.empty title="Módulo por implementar">
            Crea <span class="font-mono text-xs">resources/views/pages/admin/{{ $modulo['id'] }}.blade.php</span> y añade <span class="font-mono text-xs">'page' => '{{ $modulo['id'] }}'</span> en config/clinica.php.
            El diseño está en <strong>Panel Veterinario v2.dc.html → {{ $modulo['label'] }}</strong>.
        </x-ui.empty>
    </x-ui.card>
</div>
