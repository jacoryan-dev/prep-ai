import { Link, useForm } from '@inertiajs/react';
import { FileText, Plus, Trash2 } from 'lucide-react';
import { useRef } from 'react';
import { Action, Empty, Heading, Layout, NoticeBox } from '../../components/ui';
import type { Paper } from '../../types';

type Row = { id: number; statement: string | null; subject: string | null; topic: string | null; active: boolean; pending: string[] };
type Page = { data: Row[]; current_page: number; last_page: number; total: number; prev_page_url: string | null; next_page_url: string | null };

export default function PaperDetail({ paper, questions }: { paper: Paper; questions: Page }) {
    const dialog = useRef<HTMLDialogElement>(null);
    const removal = useForm({});
    return <Layout title="Prova de referência">
        <Link className="text-link back-link" href={`/admin/editais/${paper.notice.id}`}>Voltar ao edital</Link>
        <Heading title={paper.title} description={paper.notice.title} action={<div className="actions">
            <Action secondary className="button-danger" onClick={() => dialog.current?.showModal()}><Trash2 size={17} /> Excluir prova</Action>
            <Action href={`/admin/provas/${paper.id}/editar`} secondary>Editar prova</Action>
        </div>} />
        <section className="card padded admin-detail">
            <h2>Origem da prova</h2>{paper.source ? <p className="muted">{paper.source}</p> : <NoticeBox>Informe a origem da prova para ativar suas questões.</NoticeBox>}
        </section>
        <section className="dashboard-section">
            <div className="section-heading"><div><h2>Banco de questões</h2><p>{questions.total} registros</p></div><Action href={`/admin/provas/${paper.id}/questoes/nova`}><Plus size={18} /> Nova questão</Action></div>
            <div className="card">
                {questions.data.length ? <ul className="catalog-rows">{questions.data.map((question) => <li key={question.id}>
                    <Link href={`/admin/questoes/${question.id}/editar`} className="catalog-row catalog-question">
                        <div><small>{[question.subject, question.topic].filter(Boolean).join(' · ') || 'Matéria pendente'}</small><strong>{question.statement || 'Enunciado pendente'}</strong>
                            {question.pending.length > 0 && <small>Pendências: {question.pending.join(', ')}.</small>}</div>
                        <span className={`pill ${question.active ? 'pill-green' : 'pill-neutral'}`}>{question.active ? 'Ativa' : 'Rascunho'}</span>
                    </Link>
                </li>)}</ul> : <Empty Icon={FileText} title="Nenhuma questão cadastrada" text="Cadastre uma questão com enunciado, alternativas e gabarito." />}
                {questions.last_page > 1 && <nav className="pagination" aria-label="Páginas do banco de questões">
                    {questions.prev_page_url && <Action href={questions.prev_page_url} secondary>Anterior</Action>}
                    <span>Página {questions.current_page} de {questions.last_page}</span>
                    {questions.next_page_url && <Action href={questions.next_page_url} secondary>Próxima</Action>}
                </nav>}
            </div>
        </section>
        <dialog ref={dialog} className="confirm-dialog" aria-labelledby="delete-title" aria-describedby="delete-description">
            <div className="tile-icon tone-danger"><Trash2 size={21} /></div>
            <h2 id="delete-title">Excluir prova de referência?</h2>
            <p id="delete-description">
                A prova <strong>{paper.title}</strong> e {questions.total === 1 ? 'a questão cadastrada nela serão excluídas' : `as ${questions.total} questões cadastradas nela serão excluídas`} do catálogo. Os simulados já gerados continuam disponíveis para os candidatos. Essa ação não pode ser desfeita.
            </p>
            <div className="actions">
                <Action secondary disabled={removal.processing} onClick={() => dialog.current?.close()}>Cancelar</Action>
                <Action className="button-danger-solid" disabled={removal.processing} onClick={() => removal.delete(`/admin/provas/${paper.id}`, { onFinish: () => dialog.current?.close() })}>{removal.processing ? 'Excluindo…' : 'Excluir prova'}</Action>
            </div>
        </dialog>
    </Layout>;
}
