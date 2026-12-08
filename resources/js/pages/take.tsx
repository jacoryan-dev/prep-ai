import { Head, Link, useForm } from '@inertiajs/react';
import { Check, ChevronDown, Clock3, Flag, Grid2X2, ListChecks, LogOut } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Action, Brand, letter, NoticeBox } from '../components/ui';
import type { Question, Simulation } from '../types';

type Pending = { questionId: number; choice: number | null };
type Props = { simulation: Simulation; questions: Question[]; answers: Record<number, number>; endsAt: number; serverTime: number };

function clock(seconds: number) {
    const digits = (value: number) => String(value).padStart(2, '0');
    const hours = Math.floor(seconds / 3600);
    return `${hours ? `${digits(hours)}:` : ''}${digits(Math.floor(seconds / 60) % 60)}:${digits(seconds % 60)}`;
}

export default function Take({ simulation, questions, answers: initial, endsAt, serverTime }: Props) {
    const [index, setIndex] = useState(0);
    const [answers, setAnswers] = useState(initial);
    const [pending, setPending] = useState<Pending | null>(null);
    const [saveError, setSaveError] = useState<{ message: string; change: Pending } | null>(null);
    const [hasSaved, setHasSaved] = useState(false);
    const [time, setTime] = useState(Math.max(0, Math.ceil(endsAt - serverTime)));
    const busy = useRef(false);
    const dialog = useRef<HTMLDialogElement>(null);
    const map = useRef<HTMLDetailsElement>(null);
    const questionHeading = useRef<HTMLHeadingElement>(null);
    const form = useForm({});
    const path = `/simulados/${simulation.id}`;
    const question = questions[index];
    const answered = Object.keys(answers).length;
    const blank = simulation.total - answered;
    const selected = pending?.questionId === question.id ? pending.choice : (answers[question.id] ?? null);
    const expired = time === 0;

    useEffect(() => {
        const started = performance.now();
        const tick = () => setTime(Math.max(0, Math.ceil(endsAt - serverTime - (performance.now() - started) / 1000)));
        const timer = window.setInterval(tick, 250);
        return () => window.clearInterval(timer);
    }, [endsAt, serverTime]);

    function go(next: number) {
        setIndex(next);
        requestAnimationFrame(() => questionHeading.current?.focus());
    }

    async function save(questionId: number, choice: number | null) {
        if (expired || busy.current) return;
        const change = { questionId, choice };
        busy.current = true;
        setPending(change);
        setSaveError(null);

        try {
            const token = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='));
            const response = await fetch(`${path}/resposta`, {
                method: 'PUT',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': token ? decodeURIComponent(token.slice('XSRF-TOKEN='.length)) : '',
                },
                body: JSON.stringify({ question_id: questionId, choice }),
            });
            if (!response.ok) {
                const data = await response.json().catch(() => null);
                throw new Error(data?.errors?.choice?.[0] ?? 'Não foi possível salvar a alteração. Confira a conexão ou recarregue a prova.');
            }
            if (response.status !== 204) throw new Error('A sessão pode ter expirado. Recarregue a prova antes de continuar.');
            setAnswers((previous) => {
                const next = { ...previous };
                if (choice === null) delete next[questionId];
                else next[questionId] = choice;
                return next;
            });
            setHasSaved(true);
        } catch (error) {
            setSaveError({ message: error instanceof Error ? error.message : 'Falha ao salvar a resposta.', change });
        } finally {
            busy.current = false;
            setPending(null);
        }
    }

    return <div className="test-shell">
        <Head title="Prova on-line" />
        <header className="test-header">
            <div className="test-header-inner">
                <Link href="/inicio" aria-label="PrepAI, início"><Brand /></Link>
                <div className="test-header-main"><strong>{simulation.notice}</strong><small>Prova on-line{simulation.demo ? ' · Material demonstrativo' : ''}</small></div>
                <div className={`timer ${expired ? 'timer-expired' : ''}`}><Clock3 size={19} /><span className="timer-label">Tempo restante</span><time>{clock(time)}</time></div>
                <a className="icon-button mobile-map-link" href="#mapa-questoes" aria-label="Ir ao mapa de questões" title="Mapa de questões" onClick={() => { if (map.current) map.current.open = true; }}><Grid2X2 size={18} /></a>
                <Link href="/inicio" className="icon-button test-exit" aria-label="Voltar ao painel" title="Voltar ao painel"><LogOut size={20} /></Link>
            </div>
        </header>
        <main className="test-content">
            {expired && <NoticeBox type="error">O tempo terminou. Você pode entregar as respostas que já foram salvas.</NoticeBox>}
            <div className="test-grid">
                <section className="card question-card" aria-labelledby="question-heading">
                    <div className="question-header">
                        <span className="pill pill-brand">{question.subject}</span>{question.topic && <small>{question.topic}</small>}
                    </div>
                    <h1 id="question-heading" ref={questionHeading} tabIndex={-1}>Questão {question.position} <span>de {simulation.total}</span></h1>
                    <p className="statement">{question.statement}</p>
                    <fieldset className="alternatives" disabled={expired || pending !== null}>
                        <legend className="sr-only">Selecione a alternativa</legend>
                        {question.options.map((option) => <label key={option.position} className={`alternative ${selected === option.position ? 'selected' : ''}`}>
                            <input type="radio" name={`question-${question.id}`} value={option.position} checked={selected === option.position} onChange={() => void save(question.id, option.position)} />
                            <span className="option-letter">{letter(option.position)}</span><span className="option-text">{option.body}</span>
                            {selected === option.position && <Check size={18} className="option-check" aria-hidden="true" />}
                        </label>)}
                    </fieldset>
                    <div className="question-status">
                        <p role="status">{pending ? 'Salvando resposta…' : hasSaved && !saveError ? 'Respostas salvas' : 'Salvamento automático'}</p>
                        <button type="button" className="text-link" disabled={selected === null || expired || pending !== null} onClick={() => void save(question.id, null)}>Limpar resposta</button>
                    </div>
                    {saveError && <NoticeBox type="error">Questão {questions.find((item) => item.id === saveError.change.questionId)?.position}. {saveError.message} {!expired && <button className="text-link" type="button" onClick={() => void save(saveError.change.questionId, saveError.change.choice)}>Tentar salvar novamente</button>}</NoticeBox>}
                    <div className="question-actions">
                        <Action secondary disabled={index === 0} onClick={() => go(index - 1)}>Anterior</Action>
                        <Action secondary={index === questions.length - 1} onClick={() => index < questions.length - 1 ? go(index + 1) : dialog.current?.showModal()}
                            disabled={index === questions.length - 1 && (pending !== null || form.processing)}>{index < questions.length - 1 ? 'Próxima questão' : 'Entregar simulado'}</Action>
                    </div>
                </section>
                <aside className="test-aside">
                    <section className="card test-progress" aria-labelledby="progress-title">
                        <div className="test-progress-title"><ListChecks size={21} /><h2 id="progress-title">Progresso da prova</h2></div>
                        <div className="progress-caption"><span>{answered} de {simulation.total} respondidas</span><strong>{Math.round(100 * answered / simulation.total)}%</strong></div>
                        <progress max={simulation.total} value={answered} aria-label="Questões respondidas" />
                        <details id="mapa-questoes" ref={map} className="question-map" open>
                            <summary>Mapa de questões <ChevronDown size={17} /></summary>
                            <div className="map-grid">{questions.map((item, position) => <button
                                key={item.id} type="button" className={`map-cell ${answers[item.id] ? 'map-answered' : ''} ${position === index ? 'map-current' : ''}`}
                                onClick={() => go(position)} aria-current={position === index ? 'step' : undefined}
                                aria-label={`Questão ${item.position}, ${answers[item.id] ? 'respondida' : 'pendente'}`}>
                                {item.position}{answers[item.id] && <span className="map-dot" aria-hidden="true" />}
                            </button>)}</div>
                            <div className="map-legend"><span><i className="legend-answered" /> Respondida</span><span><i /> Pendente</span></div>
                        </details>
                        <Action secondary disabled={pending !== null || form.processing} onClick={() => dialog.current?.showModal()}><Flag size={17} /> Entregar simulado</Action>
                    </section>
                </aside>
            </div>
        </main>
        <dialog ref={dialog} className="confirm-dialog" aria-labelledby="submit-title" aria-describedby="submit-description">
            <div className="tile-icon"><Flag size={21} /></div>
            <h2 id="submit-title">Entregar simulado?</h2>
            <p id="submit-description">{blank > 0 ? `${blank} ${blank === 1 ? 'questão ficará em branco' : 'questões ficarão em branco'}.` : 'Todas as questões foram respondidas.'} Após a entrega, as respostas ficam bloqueadas.</p>
            {saveError && <NoticeBox type="error">A última alteração falhou. A correção usará as respostas que constam como salvas.</NoticeBox>}
            {Object.entries(form.errors).map(([field, error]) => <NoticeBox key={field} type="error">{String(error)}</NoticeBox>)}
            <div className="actions">
                <Action secondary disabled={form.processing} onClick={() => dialog.current?.close()}>Voltar à prova</Action>
                <Action disabled={form.processing || pending !== null} onClick={() => form.post(`${path}/entregar`)}>{form.processing ? 'Corrigindo…' : 'Confirmar entrega'}</Action>
            </div>
        </dialog>
    </div>;
}
