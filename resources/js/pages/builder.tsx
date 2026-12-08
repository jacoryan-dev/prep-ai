import { useForm } from '@inertiajs/react';
import { BookOpen, Check, ClipboardList, Clock3, Layers3, ListChecks } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Action, duration, Empty, Field, Heading, Input, Layout, NoticeBox } from '../components/ui';
import type { Competition } from '../types';

const steps = ['Concurso e edital', 'Matérias', 'Quantidade', 'Revisão'];

export default function Builder({ competitions }: { competitions: Competition[] }) {
    const [step, setStep] = useState(0);
    const [competitionId, setCompetitionId] = useState(competitions[0]?.id ?? 0);
    const [attempt, recheck] = useState(0);
    const [availability, setAvailability] = useState<{ key: string; count?: number; error?: string }>({ key: '' });
    const titleRef = useRef<HTMLHeadingElement>(null);
    const form = useForm({ notice_id: competitions[0]?.notices[0]?.id ?? 0, subject_ids: [] as number[], total: '5', request_key: crypto.randomUUID() });
    const competition = competitions.find((item) => item.id === competitionId);
    const notice = competition?.notices.find((item) => item.id === form.data.notice_id);
    const subjectIds = form.data.subject_ids;
    const query = new URLSearchParams({ notice_id: String(form.data.notice_id) });
    subjectIds.forEach((id) => query.append('subject_ids[]', String(id)));
    const queryKey = query.toString();
    const available = availability.key === queryKey ? availability.count : undefined;
    const availabilityError = availability.key === queryKey ? availability.error : undefined;
    const total = Number(form.data.total);
    const validTotal = Number.isInteger(total) && total >= 1 && total <= 100;
    const estimated = notice && validTotal ? Math.max(1, Math.round(total * notice.reference_minutes * 60 / notice.reference_total)) : null;
    const selectedSubjects = notice?.subjects.filter((subject) => subjectIds.includes(subject.id)) ?? [];

    useEffect(() => {
        if (!notice || !subjectIds.length) return;
        const controller = new AbortController();
        fetch(`/simulados/disponibilidade?${queryKey}`, { signal: controller.signal, headers: { Accept: 'application/json' } })
            .then(async (response) => {
                const data = await response.json();
                setAvailability(response.ok ? { key: queryKey, count: data.count } : { key: queryKey, error: data.message ?? 'Atualize a disponibilidade e tente novamente.' });
            })
            .catch(() => {
                if (!controller.signal.aborted) setAvailability({ key: queryKey, error: 'Não foi possível consultar a disponibilidade.' });
            });
        return () => controller.abort();
    }, [notice, subjectIds.length, queryKey, attempt]);

    function go(next: number) {
        setStep(next);
        requestAnimationFrame(() => titleRef.current?.focus());
    }

    function chooseNotice(id: number) {
        const next = competitions.flatMap((item) => item.notices).find((item) => item.id === id);
        form.setData({ ...form.data, notice_id: id, subject_ids: subjectIds.filter((subject) => next?.subjects.some((item) => item.id === subject)) });
        form.clearErrors();
    }

    const canContinue = [
        Boolean(notice),
        subjectIds.length > 0 && available !== undefined && available > 0,
        validTotal && available !== undefined && total <= available,
        validTotal && available !== undefined && total <= available,
    ][step];

    function submit() {
        if (!canContinue || form.processing) return;
        if (step < 3) {
            go(step + 1);
            return;
        }
        form.post('/simulados', {
            preserveScroll: true,
            onError: (errors) => {
                if (errors.subject_ids) go(1);
                else if (errors.total) go(2);
                else if (errors.notice_id) go(0);
                setAvailability({ key: '' });
                recheck((value) => value + 1);
            },
        });
    }

    if (!competitions.length) return <Layout title="Novo simulado">
        <Heading title="Novo simulado" />
        <div className="card"><Empty title="Catálogo indisponível" text="Nenhum edital está cadastrado. Volte quando houver um edital disponível." action={<Action href="/inicio" secondary>Voltar ao início</Action>} /></div>
    </Layout>;

    return <Layout title="Novo simulado">
        <Heading title="Novo simulado" description="Configure a prova de acordo com seu objetivo de estudo." />
        <ol className="steps" aria-label="Etapas da montagem">
            {steps.map((label, index) => <li key={label} className={`step ${index === step ? 'step-current' : ''} ${index < step ? 'step-done' : ''}`} aria-current={index === step ? 'step' : undefined}>
                <button type="button" disabled={index >= step || form.processing} onClick={() => go(index)}><span className="step-number">{index < step ? <Check size={16} /> : index + 1}</span><span>{label}</span></button>
            </li>)}
        </ol>
        <div className="builder-grid">
            <section className="card wizard-card">
                <form onSubmit={(event) => { event.preventDefault(); submit(); }}>
                    <div className="wizard-body form-stack">
                        <div><h2 tabIndex={-1} ref={titleRef}>{['Selecione o edital', 'Selecione as matérias', 'Defina a quantidade', 'Confira sua configuração'][step]}</h2>
                            <p className="muted">{['Escolha o concurso e o edital que servirão de referência.', 'Você pode combinar matérias do mesmo edital.', 'Você pode solicitar de 1 a 100 questões.', 'Confira a seleção antes de gerar a prova.'][step]}</p></div>
                        {step === 0 && <>
                            <Field id="competition" label="Concurso">
                                <select id="competition" value={competitionId} onChange={(event) => {
                                    const id = Number(event.target.value);
                                    setCompetitionId(id);
                                    chooseNotice(competitions.find((item) => item.id === id)?.notices[0]?.id ?? 0);
                                }}>{competitions.map((item) => <option key={item.id} value={item.id}>{item.court} · {item.name}</option>)}</select>
                            </Field>
                            <Field id="notice" label="Edital" error={form.errors.notice_id}>
                                <select id="notice" value={form.data.notice_id} onChange={(event) => chooseNotice(Number(event.target.value))}>{competition?.notices.map((item) => <option key={item.id} value={item.id}>{item.title} · {item.year}</option>)}</select>
                            </Field>
                            {notice && <div className="selection-info"><Layers3 size={20} /><div><strong>{notice.position}</strong><small>{notice.board} · {notice.reference_total} questões em {notice.reference_minutes} min</small></div></div>}
                        </>}
                        {step === 1 && <>
                            {notice?.subjects.length ? <fieldset className="subject-list"><legend className="sr-only">Matérias do edital</legend>
                                {notice.subjects.map((subject) => <label key={subject.id} className={`subject-option ${subjectIds.includes(subject.id) ? 'selected' : ''}`}>
                                    <BookOpen size={18} /><span>{subject.name}</span><input type="checkbox" checked={subjectIds.includes(subject.id)}
                                        onChange={(event) => {
                                            form.clearErrors('subject_ids', 'total');
                                            form.setData('subject_ids', event.target.checked ? [...subjectIds, subject.id] : subjectIds.filter((id) => id !== subject.id));
                                        }} /></label>)}
                            </fieldset> : <NoticeBox>Este edital ainda não tem matérias cadastradas. Volte e escolha outro edital.</NoticeBox>}
                            {form.errors.subject_ids && <NoticeBox type="error">{form.errors.subject_ids}</NoticeBox>}
                            <p className="muted" aria-live="polite">{!subjectIds.length ? 'Selecione ao menos uma matéria para avançar.' : available === 0 ? 'Nenhuma questão elegível. Altere as matérias ou volte para escolher outro edital.' : available === undefined ? availabilityError ? '' : 'Consultando questões elegíveis…' : `${available} questões elegíveis para a seleção.`}</p>
                        </>}
                        {step === 2 && <>
                            <Input id="total" label="Quantidade de questões" type="number" min={1} max={100} value={form.data.total} onChange={(event) => { form.clearErrors('total'); form.setData('total', event.target.value); }}
                                error={form.errors.total ?? (!validTotal ? 'Informe um número inteiro entre 1 e 100.' : available !== undefined && total > available ? `Há ${available} questões elegíveis. Reduza a quantidade ou altere as matérias.` : undefined)}
                                hint={available === undefined ? 'Consultando a disponibilidade…' : `${available} questões elegíveis para esta seleção.`} />
                            <div className="preset-row" aria-label="Quantidades sugeridas">{[5, 10, 20, 50, 100].map((value) => <button key={value} type="button" aria-pressed={total === value} disabled={available === undefined || value > available} className={`preset ${total === value ? 'selected' : ''}`} onClick={() => { form.clearErrors('total'); form.setData('total', String(value)); }}>{value}</button>)}</div>
                        </>}
                        {step === 3 && notice && <>
                            <dl className="definition"><div><dt>Edital</dt><dd>{notice.title} · {notice.year}</dd></div><div><dt>Matérias</dt><dd>{selectedSubjects.map((subject) => subject.name).join(', ')}</dd></div><div><dt>Questões</dt><dd>{total}</dd></div><div><dt>Duração estimada</dt><dd>{estimated && duration(estimated)}</dd></div></dl>
                            <NoticeBox>A seleção usa o banco ativo e exclui as questões do seu último simulado gerado.</NoticeBox>
                        </>}
                        {step > 0 && availabilityError && <NoticeBox type="error">{availabilityError} <button type="button" className="text-link" onClick={() => { setAvailability({ key: '' }); recheck((value) => value + 1); }}>Tentar novamente</button></NoticeBox>}
                        {form.errors.request_key && <NoticeBox type="error">{form.errors.request_key}</NoticeBox>}
                    </div>
                    <div className="wizard-actions"><div>{step === 0 ? <Action href="/inicio" secondary>Cancelar</Action> : <Action secondary disabled={form.processing} onClick={() => go(step - 1)}>Voltar</Action>}</div>
                        <Action type="submit" disabled={!canContinue || form.processing}>{form.processing ? 'Gerando simulado…' : step === 3 ? 'Gerar simulado' : 'Continuar'}</Action></div>
                </form>
            </section>
            <aside className="card plan-card" aria-label="Resumo da montagem">
                <div className="tile-icon"><ClipboardList size={20} /></div>
                <h2>Configuração da prova</h2>
                {competition?.demo && <span className="pill pill-brand">Edital demonstrativo</span>}
                <dl className="plan-list">
                    <div><Layers3 size={18} /><span><dt>Edital</dt><dd>{notice?.title ?? 'A selecionar'}</dd></span></div>
                    <div><BookOpen size={18} /><span><dt>Matérias</dt><dd>{subjectIds.length ? `${subjectIds.length} selecionada(s)` : 'A selecionar'}</dd></span></div>
                    <div><ListChecks size={18} /><span><dt>Questões</dt><dd>{validTotal ? total : '—'}</dd></span></div>
                    <div><Clock3 size={18} /><span><dt>Duração estimada</dt><dd>{estimated ? duration(estimated) : '—'}</dd></span></div>
                </dl>
            </aside>
        </div>
    </Layout>;
}
