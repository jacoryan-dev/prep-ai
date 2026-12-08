import { useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { Action, Field, Heading, Input, Layout, letter, NoticeBox } from '../../components/ui';
import type { Competition, Notice, Option, Paper, Subject } from '../../types';

type QuestionRecord = {
    id: number; subject_id: number | null; topic: string | null; statement: string | null;
    explanation: string | null; correct_position: number | null; active: boolean; alternatives: Option[];
};

function Frame({ title, context, back, processing, submit, children }: {
    title: string; context?: string; back: string; processing: boolean;
    submit: (event: FormEvent<HTMLFormElement>) => void; children: ReactNode;
}) {
    return <Layout title={title}>
        <Heading title={title} description={context} />
        <form className="card admin-form" onSubmit={submit}>
            <div className="form-stack padded">{children}</div>
            <div className="wizard-actions"><Action secondary href={back}>Cancelar</Action><Action type="submit" disabled={processing}>{processing ? 'Salvando…' : 'Salvar'}</Action></div>
        </form>
    </Layout>;
}

function CompetitionForm({ record }: { record: Competition | null }) {
    const form = useForm({ name: record?.name ?? '', court: record?.court ?? '', demo: record?.demo ?? true });
    return <Frame title={record ? 'Editar concurso' : 'Novo concurso'} back="/admin" processing={form.processing} submit={(event) => {
        event.preventDefault();
        if (record) form.put(`/admin/concursos/${record.id}`);
        else form.post('/admin/concursos');
    }}>
        <Input id="court" label="Tribunal (sigla)" required maxLength={80} value={form.data.court} onChange={(event) => form.setData('court', event.target.value)} error={form.errors.court} />
        <Input id="name" label="Nome do concurso" required maxLength={140} value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} error={form.errors.name} />
        <label className="check-label"><input type="checkbox" checked={form.data.demo} onChange={(event) => form.setData('demo', event.target.checked)} /> Identificar como material demonstrativo</label>
    </Frame>;
}

function NoticeForm({ record, competition, subjects }: { record: Notice | null; competition: Competition; subjects: Subject[] }) {
    const form = useForm({
        title: record?.title ?? '', position: record?.position ?? '', board: record?.board ?? '',
        year: record?.year?.toString() ?? '2026', reference_minutes: record?.reference_minutes?.toString() ?? '',
        reference_total: record?.reference_total?.toString() ?? '', subject_ids: record?.subjects.map((subject) => subject.id) ?? [],
    });
    const fields = [
        ['title', 'Título do edital', 'text', 140],
        ['position', 'Cargo', 'text', 120],
        ['board', 'Banca', 'text', 120],
        ['year', 'Ano', 'number', 2100],
        ['reference_minutes', 'Duração da prova em minutos', 'number', 1440],
        ['reference_total', 'Total de questões da prova', 'number', 1000],
    ] as const;
    return <Frame title={record ? 'Editar edital' : 'Novo edital'} context={competition.name} back={record ? `/admin/editais/${record.id}` : '/admin'} processing={form.processing} submit={(event) => {
        event.preventDefault();
        if (record) form.put(`/admin/editais/${record.id}`);
        else form.post(`/admin/concursos/${competition.id}/editais`);
    }}>
        <div className="form-grid">{fields.map(([key, label, type, max]) => <Input key={key} id={key} label={label} required type={type}
            maxLength={type === 'text' ? max : undefined} min={type === 'number' ? key === 'year' ? 1900 : 1 : undefined} max={type === 'number' ? max : undefined}
            value={form.data[key]} onChange={(event) => form.setData(key, event.target.value)} error={form.errors[key]} />)}</div>
        <fieldset className="form-stack">
            <legend>Matérias vinculadas</legend>
            {subjects.map((subject) => <label className="check-label" key={subject.id}>
                <input type="checkbox" checked={form.data.subject_ids.includes(subject.id)} onChange={(event) => form.setData('subject_ids', event.target.checked
                    ? [...form.data.subject_ids, subject.id] : form.data.subject_ids.filter((id) => id !== subject.id))} />{subject.name}
            </label>)}
            {!subjects.length && <NoticeBox>Cadastre uma matéria no catálogo antes de criar o edital.</NoticeBox>}
            {form.errors.subject_ids && <NoticeBox type="error">{form.errors.subject_ids}</NoticeBox>}
        </fieldset>
    </Frame>;
}

function PaperForm({ record, notice }: { record: Paper | null; notice: Notice }) {
    const form = useForm({ title: record?.title ?? '', source: record?.source ?? '' });
    return <Frame title={record ? 'Editar prova de referência' : 'Nova prova de referência'} context={notice.title} back={record ? `/admin/provas/${record.id}` : `/admin/editais/${notice.id}`} processing={form.processing} submit={(event) => {
        event.preventDefault();
        if (record) form.put(`/admin/provas/${record.id}`);
        else form.post(`/admin/editais/${notice.id}/provas`);
    }}>
        <Input id="title" label="Título da prova" required maxLength={140} value={form.data.title} onChange={(event) => form.setData('title', event.target.value)} error={form.errors.title} />
        <Input id="source" label="Origem da prova" maxLength={500} hint={record ? 'Ao remover a origem, as questões ativas desta prova voltam a rascunho.' : 'Identifique a fonte do conteúdo. A origem é exigida para ativar questões.'} value={form.data.source} onChange={(event) => form.setData('source', event.target.value)} error={form.errors.source} />
    </Frame>;
}

function QuestionForm({ record, paper, subjects }: { record: QuestionRecord | null; paper: Paper; subjects: Subject[] }) {
    const optionCount = Math.max(4, ...((record?.alternatives ?? []).map((option) => option.position)));
    const form = useForm({
        subject_id: record?.subject_id?.toString() ?? '', topic: record?.topic ?? '',
        statement: record?.statement ?? '', explanation: record?.explanation ?? '',
        options: Array.from({ length: optionCount }, (_, index) => record?.alternatives.find((option) => option.position === index + 1)?.body ?? ''),
        correct_position: record?.correct_position?.toString() ?? '', active: record?.active ?? false,
    });
    const pending = [
        !paper.source && 'origem da prova',
        !form.data.subject_id && 'matéria',
        !form.data.statement.trim() && 'enunciado',
        form.data.options.filter((option) => option.trim()).length < 2 && 'pelo menos duas alternativas',
        !form.data.options[Number(form.data.correct_position) - 1]?.trim() && 'gabarito',
    ].filter(Boolean);

    return <Frame title={record ? 'Editar questão' : 'Nova questão'} context={paper.title} back={`/admin/provas/${paper.id}`} processing={form.processing} submit={(event) => {
        event.preventDefault();
        if (record) form.put(`/admin/questoes/${record.id}`);
        else form.post(`/admin/provas/${paper.id}/questoes`);
    }}>
        {pending.length > 0 && <NoticeBox>Pendências para ativação: {pending.join(', ')}. Você pode salvar como rascunho.</NoticeBox>}
        <div className="form-grid">
            <Field id="subject_id" label="Matéria" error={form.errors.subject_id}>
                <select id="subject_id" value={form.data.subject_id} onChange={(event) => form.setData('subject_id', event.target.value)}>
                    <option value="">Selecione uma matéria</option>{subjects.map((subject) => <option key={subject.id} value={subject.id}>{subject.name}</option>)}
                </select>
            </Field>
            <Input id="topic" label="Assunto (opcional)" maxLength={120} value={form.data.topic} onChange={(event) => form.setData('topic', event.target.value)} error={form.errors.topic} />
        </div>
        <Field id="statement" label="Enunciado" error={form.errors.statement}>
            <textarea id="statement" rows={5} maxLength={8000} value={form.data.statement} onChange={(event) => form.setData('statement', event.target.value)} />
        </Field>
        <fieldset className="form-stack">
            <legend>Alternativas</legend>
            {form.data.options.map((option, index) => <Input key={index} id={`option-${index}`} label={`Alternativa ${letter(index + 1)}`} maxLength={2000}
                value={option} onChange={(event) => form.setData('options', form.data.options.map((item, optionIndex) => optionIndex === index ? event.target.value : item))}
                error={form.errors[`options.${index}`]} />)}
            {form.errors.options && <NoticeBox type="error">{form.errors.options}</NoticeBox>}
            {form.data.options.length < 8 && <div><Action secondary onClick={() => form.setData('options', [...form.data.options, ''])}><Plus size={17} /> Adicionar alternativa</Action></div>}
        </fieldset>
        <Field id="correct_position" label="Gabarito" error={form.errors.correct_position}>
            <select id="correct_position" value={form.data.correct_position} onChange={(event) => form.setData('correct_position', event.target.value)}>
                <option value="">Selecione a alternativa correta</option>{form.data.options.map((option, index) => <option key={index} value={index + 1} disabled={!option.trim()}>Alternativa {letter(index + 1)}</option>)}
            </select>
        </Field>
        <Field id="explanation" label="Explicação (opcional)" error={form.errors.explanation}>
            <textarea id="explanation" rows={3} maxLength={8000} value={form.data.explanation} onChange={(event) => form.setData('explanation', event.target.value)} />
        </Field>
        <label className="check-label"><input type="checkbox" checked={form.data.active} onChange={(event) => form.setData('active', event.target.checked)} /> Ativar e disponibilizar para geração</label>
        {form.errors.active && <NoticeBox type="error">{form.errors.active}</NoticeBox>}
    </Frame>;
}

type Props =
    | { kind: 'competition'; record: Competition | null }
    | { kind: 'notice'; record: Notice | null; parent: Competition; subjects: Subject[] }
    | { kind: 'paper'; record: Paper | null; parent: Notice }
    | { kind: 'question'; record: QuestionRecord | null; parent: Paper; subjects: Subject[] };

export default function CatalogForm(props: Props) {
    switch (props.kind) {
        case 'competition': return <CompetitionForm record={props.record} />;
        case 'notice': return <NoticeForm record={props.record} competition={props.parent} subjects={props.subjects} />;
        case 'paper': return <PaperForm record={props.record} notice={props.parent} />;
        case 'question': return <QuestionForm record={props.record} paper={props.parent} subjects={props.subjects} />;
    }
}
