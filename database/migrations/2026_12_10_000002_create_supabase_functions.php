<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Postgres-only pieces that run inside Supabase: matching,
 * mutual reveal, Row Level Security and Realtime. Skipped on SQLite (tests).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            -- Everyone I share at least 5 votes with, most alike first.
            -- First row = twin, last row = nemesis.
            create or replace function my_matches(p_user bigint)
            returns table (other_id bigint, shared int, match_pct int)
            language sql stable as $$
              select o.voter_id,
                     count(*)::int,
                     round(100.0 * count(*) filter (where o.agree = m.agree) / count(*))::int
              from votes m
              join votes o on o.take_id = m.take_id and o.voter_id <> m.voter_id
              where m.voter_id = p_user
              group by o.voter_id
              having count(*) >= 5
              order by 3 desc, 2 desc, 1;
            $$;

            -- A name comes back only when BOTH people asked to reveal.
            create or replace function revealed_name(p_user bigint, p_other bigint)
            returns text
            language sql stable as $$
              select u.name from users u
              where u.id = p_other
                and exists (select 1 from reveals where requester_id = p_user and target_id = p_other)
                and exists (select 1 from reveals where requester_id = p_other and target_id = p_user);
            $$;

            -- Lock every table down for Supabase's public API. Laravel connects as
            -- the owner and bypasses RLS; the browser's anon key may only read takes
            -- (for Realtime), and never authors, votes, reveals or users.
            do $$
            declare t text;
            begin
              for t in select tablename from pg_tables where schemaname = 'public' loop
                execute format('alter table public.%I enable row level security', t);
              end loop;
            end $$;

            drop policy if exists "public can read takes" on takes;
            create policy "public can read takes" on takes for select to anon, authenticated using (true);
        SQL);

        // Realtime: broadcast changes to takes (hot/cold counts).
        DB::unprepared(<<<'SQL'
            do $$
            begin
              if exists (select 1 from pg_publication where pubname = 'supabase_realtime')
                 and not exists (
                   select 1 from pg_publication_tables
                   where pubname = 'supabase_realtime' and tablename = 'takes'
                 ) then
                alter publication supabase_realtime add table takes;
              end if;
            end $$;
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            drop function if exists my_matches(bigint);
            drop function if exists revealed_name(bigint, bigint);
        SQL);
    }
};
