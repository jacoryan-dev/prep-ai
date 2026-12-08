import { Link, usePage } from '@inertiajs/react';
import { BookOpen, ClipboardCheck, ClipboardList, Clock3, FileText, Plus, Target } from 'lucide-react';
import { Action, duration, Empty, Heading, HistoryList, Layout, number, Stat } from '../components/ui';
import type { HistoryRow, Shared, Simulation } from '../types';

type Props = {
    recent: HistoryRow[]; active: (Simulation & { expired: boolean })[];
    draft: Simulation | null; stats: { completed: number; questions: number; average: number | null };
};

export default function Dashboard({ recent, active, draft, stats }: Props) {
    const name = usePage<Shared>().props.auth.user!.name.split(' ')[0];
    return <Layout title="Visão geral">
        <Heading title={`Olá, ${name}!`} description="Acompanhe seu desempenho e organize o próximo treino." />
        <section className="dashboard-hero" aria-labelledby="hero-title">
            <div className="hero-content">
                <span className="hero-icon"><BookOpen size={19} /></span>
                <h2 id="hero-title">Seu próximo simulado</h2>
                <p>Escolha o edital, selecione as matérias e monte uma prova no seu ritmo.</p>
                <Action href="/simulados/novo"><Plus size={19} /> Novo simulado</Action>
            </div>
            <div className="hero-art" aria-hidden="true"><div className="hero-rings" /><div className="hero-sheet"><ClipboardCheck size={70} strokeWidth={1.2} /></div><div className="hero-chip hero-chip-clock"><Clock3 size={22} /></div><div className="hero-chip hero-chip-target"><Target size={23} /></div></div>
        </section>
        <div className="stats-grid">
            <Stat Icon={ClipboardCheck} label="Simulados concluídos" value={stats.completed} />
            <Stat Icon={Target} label="Média de acertos" value={stats.average === null ? '—' : `${number.format(stats.average)}%`} tone="green" />
            <Stat Icon={FileText} label="Questões em simulados concluídos" value={stats.questions} tone="rose" />
        </div>
        {(active.length > 0 || draft) && <section className="dashboard-section">
            <div className="section-heading"><h2>Retome seus simulados</h2></div>
            <div className="card dashboard-list">
                {active.map((item) => <div key={item.id} className="dashboard-row">
                    <span className="tile-icon"><Clock3 size={19} /></span><div><strong>{item.notice}</strong><small>{item.total} questões · {item.expired ? 'Prazo encerrado' : 'Em andamento'}</small></div>
                    <Action href={`/simulados/${item.id}/prova`} secondary>{item.expired ? 'Abrir e entregar' : 'Continuar'}</Action>
                </div>)}
                {draft && <div className="dashboard-row">
                    <span className="tile-icon"><ClipboardList size={19} /></span><div><strong>{draft.notice}</strong><small>{draft.total} questões · {duration(draft.duration)} · Pronto para iniciar</small></div>
                    <Action href={`/simulados/${draft.id}`} secondary>Abrir simulado</Action>
                </div>}
            </div>
        </section>}
        <section className="dashboard-section">
            <div className="section-heading"><div><h2>Resultados recentes</h2><p>Confira o desempenho nos últimos simulados entregues.</p></div>{recent.length > 0 && <Link className="text-link" href="/historico">Ver histórico</Link>}</div>
            <div className="card">{recent.length > 0 ? <HistoryList rows={recent} /> : <Empty title="Seu primeiro resultado aparecerá aqui" text="Monte e entregue um simulado para acompanhar seu desempenho." />}</div>
        </section>
    </Layout>;
}
