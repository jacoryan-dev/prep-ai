import { BookOpen, CheckCircle2, CircleMinus, ClipboardCheck, Clock3, XCircle } from 'lucide-react';
import { Action, duration, Heading, Layout, NoticeBox, number, Stat } from '../components/ui';
import type { Breakdown, Metrics, Simulation } from '../types';

function BreakdownList({ rows }: { rows: Breakdown[] }) {
    return <ul className="breakdown-list">{rows.map((row) => <li key={`${row.subject ?? ''}-${row.name}`}>
        <div className="breakdown-head"><div><strong>{row.name}</strong>{row.subject && <small>{row.subject}</small>}</div><strong>{number.format(100 * row.correct / row.total)}%</strong></div>
        <progress max={row.total} value={row.correct} aria-label={`Acertos em ${row.name}`} />
        <small>{row.correct} acertos · {row.wrong} erros · {row.blank} em branco</small>
    </li>)}</ul>;
}

export default function Result({ simulation, metrics, scoring }: { simulation: Simulation; metrics: Metrics | null; scoring: Record<'correct' | 'wrong' | 'blank', number> | null }) {
    return <Layout title="Resultado">
        <Heading title="Resultado do simulado" description={`${simulation.notice} · ${simulation.total} questões`} action={<Action href="/historico" secondary>Ver histórico</Action>} />
        {!metrics ? <NoticeBox type="error">O simulado foi entregue. O resultado está indisponível porque faltam dados válidos de gabarito ou de correção.</NoticeBox> : <>
            <section className="card result-hero" aria-label="Nota e percentual">
                <div className="result-ring" style={{ background: `conic-gradient(var(--primary) ${metrics.percent}%, var(--progress-track) 0)` }}><span>{number.format(metrics.percent)}%<small>de acertos</small></span></div>
                <div><span className="pill pill-green"><ClipboardCheck size={15} /> Simulado corrigido</span><h2>{number.format(metrics.score)} de {number.format(metrics.max_score)} pontos</h2>
                    {scoring && <p>{simulation.demo ? 'Critério demonstrativo. ' : ''}Acerto: {number.format(scoring.correct)} · Erro: {number.format(scoring.wrong)} · Branco: {number.format(scoring.blank)}</p>}
                    <p className="time-caption"><Clock3 size={16} /> Tempo médio estimado por questão: {duration(metrics.average_seconds)}</p>
                </div>
            </section>
            <div className="stats-grid">
                <Stat Icon={CheckCircle2} label="Acertos" value={metrics.correct} tone="green" />
                <Stat Icon={XCircle} label="Erros" value={metrics.wrong} tone="red" />
                <Stat Icon={CircleMinus} label="Em branco" value={metrics.blank} tone="neutral" />
            </div>
            {metrics.wrong > 0 && <div className="card review-callout"><div className="tile-icon"><BookOpen size={22} /></div><div><h2>Revise seus erros</h2><p>Compare as alternativas que você marcou com o gabarito.</p></div><Action href={`/simulados/${simulation.id}/revisao`}>Revisar erros</Action></div>}
            <div className="results-grid">
                <section className="card padded"><h2>Desempenho por matéria</h2><BreakdownList rows={metrics.subjects} /></section>
                {metrics.topics.length > 0 && <section className="card padded"><h2>Desempenho por assunto</h2><BreakdownList rows={metrics.topics} /></section>}
            </div>
        </>}
    </Layout>;
}
