import { Link, useForm } from '@inertiajs/react';
import { Building2, CheckCircle2, FileText, Layers3, Plus } from 'lucide-react';
import { Action, Empty, Heading, Input, Layout, Stat } from '../../components/ui';
import type { Competition, Subject } from '../../types';

export default function Catalog({ competitions, subjects, stats }: { competitions: Competition[]; subjects: Subject[]; stats: { notices: number; papers: number; active: number } }) {
    const form = useForm({ name: '' });
    return <Layout title="Catálogo">
        <Heading title="Catálogo de concursos" description="Gerencie editais, provas de referência e questões disponíveis para simulados." action={<Action href="/admin/concursos/novo"><Plus size={18} /> Novo concurso</Action>} />
        <div className="stats-grid">
            <Stat Icon={Layers3} label="Editais cadastrados" value={stats.notices} />
            <Stat Icon={FileText} label="Provas de referência" value={stats.papers} tone="rose" />
            <Stat Icon={CheckCircle2} label="Questões ativas" value={stats.active} tone="green" />
        </div>
        <div className="catalog-grid">
            <section aria-label="Concursos" className="catalog-list">
                {competitions.length ? competitions.map((competition) => <article key={competition.id} className="card padded catalog-competition">
                    <div className="catalog-card-header"><span className="tile-icon"><Building2 size={20} /></span><div><h2>{competition.court}</h2><p>{competition.name}</p></div>{competition.demo && <span className="pill pill-brand">Demonstrativo</span>}</div>
                    <ul className="catalog-rows">{competition.notices.map((notice) => <li key={notice.id}>
                        <Link href={`/admin/editais/${notice.id}`} className="catalog-row">
                            <div><strong>{notice.title}</strong><small>{notice.year} · {notice.position} · {notice.board}</small></div><span className="text-link">Abrir edital</span>
                        </Link>
                    </li>)}</ul>
                    {!competition.notices.length && <p className="muted">Nenhum edital cadastrado para este concurso.</p>}
                    <div className="actions"><Action secondary href={`/admin/concursos/${competition.id}/editar`}>Editar concurso</Action><Action href={`/admin/concursos/${competition.id}/editais/novo`}><Plus size={16} /> Novo edital</Action></div>
                </article>) : <div className="card"><Empty Icon={Building2} title="Nenhum concurso cadastrado" text="Cadastre o primeiro concurso para organizar seus editais." /></div>}
            </section>
            <aside className="card padded catalog-subjects">
                <h2>Matérias</h2><p className="muted">Cadastre matérias para vincular aos editais.</p>
                <ul className="tags">{subjects.map((subject) => <li key={subject.id}>{subject.name}</li>)}</ul>
                <form className="form-stack" onSubmit={(event) => { event.preventDefault(); form.post('/admin/materias', { preserveScroll: true, onSuccess: () => form.reset() }); }}>
                    <Input id="subject-name" label="Nova matéria" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} required maxLength={120} error={form.errors.name} />
                    <Action type="submit" secondary disabled={form.processing}>{form.processing ? 'Salvando…' : 'Adicionar matéria'}</Action>
                </form>
            </aside>
        </div>
    </Layout>;
}
