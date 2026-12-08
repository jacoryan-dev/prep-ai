import { History as HistoryIcon, Plus, TrendingUp } from 'lucide-react';
import { Action, date, Empty, Heading, HistoryList, Layout, number } from '../components/ui';
import type { HistoryRow } from '../types';

export default function History({ rows }: { rows: HistoryRow[] }) {
    const graded = rows.filter((row) => row.percent !== null).reverse();
    return <Layout title="Histórico">
        <Heading title="Histórico de simulados" description="Consulte suas entregas e acompanhe o percentual de acertos." action={<Action href="/simulados/novo"><Plus size={18} /> Novo simulado</Action>} />
        {rows.length === 0 ? <div className="card"><Empty Icon={HistoryIcon} title="Nenhum simulado entregue" text="Os resultados ficarão disponíveis aqui depois da entrega." /></div> : <>
            <section className="card padded history-trend">
                <div className="section-icon"><TrendingUp size={21} /><h2>Evolução de acertos</h2></div>
                {graded.length === 0 && <p className="muted">Aguardando um resultado corrigido para mostrar o percentual.</p>}
                {graded.length === 1 && <p className="muted">Primeiro resultado em {date.format(new Date(graded[0].date))}: <strong>{number.format(graded[0].percent!)}% de acertos.</strong></p>}
                {graded.length > 1 && <ol className="trend-list">{graded.map((row) => <li key={row.id}>
                    <time dateTime={row.date}>{date.format(new Date(row.date))}</time><progress aria-label={`Acertos em ${date.format(new Date(row.date))}`} max={100} value={row.percent!} /><strong>{number.format(row.percent!)}%</strong>
                </li>)}</ol>}
            </section>
            <section className="dashboard-section">
                <div className="section-heading"><h2>Tentativas entregues</h2></div>
                <div className="card"><HistoryList rows={rows} /></div>
            </section>
        </>}
    </Layout>;
}
