import { createClient } from '@supabase/supabase-js';

// Supabase Realtime: tell Livewire whenever someone posts a new take.
// Only inserts are published (see the Supabase functions migration), so no
// individual vote is ever streamed to the browser.
const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content;
const url = meta('supabase-url');
const key = meta('supabase-anon-key');

if (url && key && !window.__takesRealtime) {
    const supabase = createClient(url, key);

    window.__takesRealtime = supabase
        .channel('takes-feed')
        .on('postgres_changes', { event: 'INSERT', schema: 'public', table: 'takes' }, (payload) => {
            window.Livewire?.dispatch('take-posted', { body: payload.new.body });
        })
        .subscribe();
}
