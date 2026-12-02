{{-- Lista do diário (componente "play"). Mais novas em cima. --}}
<div class="journal">
    <template x-for="(e, i) in journal" :key="e.id">
        <div>
            <div class="scene-sep" x-show="showSceneSep(i)" x-text="'Cena ' + e.scene"></div>
            <div class="entry" :class="'k-' + e.kind">
                <div class="eh">
                    <span class="ek" x-text="kindLabel(e.kind)"></span>
                    <span class="et grow" x-text="e.title || ''"></span>
                    <template x-if="e.kind === 'fate' && e.data">
                        <span class="answer" :class="e.data.yes ? 'yes' : 'no'" x-text="e.data.answer"></span>
                    </template>
                    <template x-if="(e.kind === 'roll') && e.data && e.data.outcome">
                        <span class="pill" :class="e.data.success ? 'good' : 'bad'" x-text="e.data.total + ' · ' + e.data.outcome"></span>
                    </template>
                    <template x-if="e.kind === 'damage' && e.data">
                        <span class="pill hi" x-text="e.data.total + (e.data.effect ? ' · ' + e.data.effect.text : '')"></span>
                    </template>
                    <span class="small dim" x-text="SW.time(e.created_at)"></span>
                </div>
                <div class="eb" x-text="e.body"></div>
                <div class="tools">
                    <button class="ib sm" @click="editEntry(e)" title="Editar"><x-icon name="pen" /></button>
                    <button class="ib sm del" @click="delEntry(e)" title="Apagar"><x-icon name="trash" /></button>
                </div>
            </div>
        </div>
    </template>
    <p class="empty" x-show="!journal.length">O diário está vazio. Escreva a primeira cena.</p>
</div>
