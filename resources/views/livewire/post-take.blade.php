<form wire:submit="save" class="space-y-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
    <flux:heading>Drop a take</flux:heading>
    <flux:textarea wire:model="body" rows="2" maxlength="140" placeholder="Something people will fight about…" />
    <div class="flex items-center justify-between">
        <flux:text class="text-xs">Anonymous · {{ $remaining }} left · max 140 characters</flux:text>
        <flux:button type="submit" size="sm" variant="primary" :disabled="$remaining === 0">Post</flux:button>
    </div>
    @if ($posted)
        <flux:text class="text-xs text-emerald-600">Posted. Others can vote on it now.</flux:text>
    @endif
</form>
