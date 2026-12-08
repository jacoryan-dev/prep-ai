import { Link } from '@inertiajs/react';
import { FileText, Plus } from 'lucide-react';
import { Action, Empty, Heading, Layout } from '../../components/ui';
import type { Notice } from '../../types';

export default function NoticeDetail({ notice }: { notice: Notice }) {
    return <Layout title="Edital">
        <Link className="text-link back-link" href="/admin">Voltar ao catálogo</Link>
        <Heading title={notice.title} description={`${notice.competition.name} · ${notice.year}`} action={<Action secondary href={`/admin/editais/${notice.id}/editar`}>Editar edital</Action>} />
        <section className="card padded admin-detail">
            <h2>Dados do edital</h2>
            {notice.competition.demo && <span className="pill pill-brand">Demonstrativo</span>}
            <dl className="definition"><div><dt>Cargo</dt><dd>{notice.position}</dd></div><div><dt>Banca</dt><dd>{notice.board}</dd></div><div><dt>Prova de referência</dt><dd>{notice.reference_total} questões em {notice.reference_minutes} min</dd></div></dl>
            <h3>Matérias vinculadas</h3>
            <ul className="tags">{notice.subjects.map((subject) => <li key={subject.id}>{subject.name}</li>)}</ul>
        </section>
        <section className="dashboard-section">
            <div className="section-heading"><h2>Provas de referência</h2><Action href={`/admin/editais/${notice.id}/provas/nova`}><Plus size={17} /> Nova prova de referência</Action></div>
            <div className="card">{notice.reference_papers.length ? <ul className="catalog-rows">
                {notice.reference_papers.map((paper) => <li key={paper.id}><Link className="catalog-row" href={`/admin/provas/${paper.id}`}><span className="tile-icon"><FileText size={18} /></span><div><strong>{paper.title}</strong><small>{paper.questions_count} questão(ões) · {paper.source ?? 'Origem pendente'}</small></div><span className="text-link">Abrir prova</span></Link></li>)}
            </ul> : <Empty Icon={FileText} title="Nenhuma prova cadastrada" text="Registre a prova de referência para começar a cadastrar questões." />}</div>
        </section>
    </Layout>;
}
