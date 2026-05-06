<section class="space-y-8" data-schema-page>
    <div class="rounded-3xl border border-slate-800 bg-slate-900/70 p-6 shadow-2xl shadow-cyan-950/20">
        <p class="text-sm font-semibold uppercase tracking-[0.3em] text-cyan-300">Neo4j + Bolt</p>
        <div class="mt-3 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-white sm:text-4xl">Configurar estrutura do banco</h1>
                <p class="mt-2 max-w-3xl text-slate-300">Crie, renomeie ou exclua Labels, Relationships e Property keys sem recarregar a página inteira.</p>
            </div>
            <div class="rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-slate-300">
                <span class="block text-slate-500">Conexão</span>
                <code>bolt://neo4j:********@localhost:7687</code>
            </div>
        </div>
    </div>

    <div data-alert class="hidden rounded-2xl border px-4 py-3 text-sm"></div>

    <div class="grid gap-6 lg:grid-cols-3">
        <?php
        $columns = [
            'labels' => 'Labels',
            'relationships' => 'Relationships',
            'propertyKeys' => 'Property keys',
        ];
        foreach ($columns as $type => $title):
        ?>
            <article class="flex min-h-[28rem] flex-col rounded-3xl border border-slate-800 bg-slate-900/80 p-5 shadow-xl shadow-slate-950/40" data-schema-column="<?= htmlspecialchars($type, ENT_QUOTES) ?>">
                <div class="mb-5">
                    <h2 class="text-xl font-semibold text-white"><?= htmlspecialchars($title) ?></h2>
                    <form class="mt-4 flex gap-2" data-create-form>
                        <input
                            class="min-w-0 flex-1 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white outline-none transition placeholder:text-slate-500 focus:border-cyan-400 focus:ring-2 focus:ring-cyan-400/20"
                            name="name"
                            type="text"
                            autocomplete="off"
                            placeholder="Novo <?= htmlspecialchars($title) ?>"
                            required
                        >
                        <button class="rounded-xl bg-cyan-400 px-4 py-2 text-sm font-semibold text-slate-950 transition hover:bg-cyan-300 disabled:cursor-not-allowed disabled:opacity-60" type="submit">Adicionar</button>
                    </form>
                </div>
                <div class="flex items-center justify-between border-b border-slate-800 pb-3 text-xs uppercase tracking-[0.2em] text-slate-500">
                    <span>Itens atuais</span>
                    <span data-count>0</span>
                </div>
                <ul class="mt-3 flex-1 space-y-2" data-list></ul>
                <p class="mt-4 hidden rounded-2xl border border-dashed border-slate-700 px-4 py-8 text-center text-sm text-slate-500" data-empty>Nenhum item encontrado.</p>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<div class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm" data-modal>
    <div class="w-full max-w-md rounded-3xl border border-slate-700 bg-slate-900 p-6 shadow-2xl shadow-black/60">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.25em] text-cyan-300" data-modal-type></p>
                <h2 class="mt-2 text-2xl font-bold text-white">Configurar item</h2>
            </div>
            <button class="rounded-full border border-slate-700 p-2 text-slate-400 transition hover:border-slate-500 hover:text-white" type="button" data-modal-close aria-label="Fechar modal">
                ✕
            </button>
        </div>
        <form class="mt-6 space-y-4" data-edit-form>
            <input type="hidden" name="type">
            <input type="hidden" name="oldName">
            <label class="block text-sm font-medium text-slate-300">
                Nome
                <input class="mt-2 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-white outline-none transition focus:border-cyan-400 focus:ring-2 focus:ring-cyan-400/20" name="newName" type="text" required>
            </label>
            <div class="flex flex-col-reverse gap-3 pt-3 sm:flex-row sm:justify-between">
                <button class="rounded-xl border border-red-500/40 px-4 py-2 text-sm font-semibold text-red-200 transition hover:bg-red-500/10 disabled:cursor-not-allowed disabled:opacity-60" type="button" data-delete-button>Excluir</button>
                <button class="rounded-xl bg-cyan-400 px-5 py-2 text-sm font-semibold text-slate-950 transition hover:bg-cyan-300 disabled:cursor-not-allowed disabled:opacity-60" type="submit">Salvar alteração</button>
            </div>
        </form>
    </div>
</div>
