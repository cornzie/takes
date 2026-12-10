// Supabase Realtime: tell Livewire whenever someone posts a new take.
// Only inserts are published (see the Supabase functions migration), so no
// individual vote is ever streamed. The meta tags exist only when the app
// runs on Supabase Postgres, so on SQLite this does nothing and loads nothing.
const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content;
const url = meta('supabase-url');
const key = meta('supabase-anon-key');

if (url && key && !window.__takesRealtime) {
    window.__takesRealtime = true;

    import('@supabase/supabase-js').then(({ createClient }) => {
        createClient(url, key)
            .channel('takes-feed')
            .on('postgres_changes', { event: 'INSERT', schema: 'public', table: 'takes' }, (payload) => {
                window.Livewire?.dispatch('take-posted', { body: String(payload.new.body ?? '') });
            })
            .subscribe();
    });
}
