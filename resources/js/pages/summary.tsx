import { useForm, usePage } from '@inertiajs/react';
import { BookOpen, CheckCircle2, Clock3, Download, ListChecks, Play } from 'lucide-react';
import { useState } from 'react';
import { Action, duration, Heading, Layout, NoticeBox, Stat } from '../components/ui';
import type { Simulation } from '../types';

export default function Summary({ simulation, state }: { simulation: Simulation; state: 'ready' | 'started' | 'submitted' }) {
    const form = useForm({});
    const { errors } = usePage<{ errors: { pdf?: string } }>().props;
    const [pdfState, setPdfState] = useState<'idle' | 'loading' | 'success' | 'error'>('idle');
    const path = `/simulados/${simulation.id}`;

    async function download() {
        setPdfState('loading');
        try {
            const response = await fetch(`${path}/pdf`, { headers: { Accept: 'application/pdf, application/json' } });
            if (!response.ok || !response.headers.get('Content-Type')?.includes('application/pdf')) throw new Error();
            const url = URL.createObjectURL(await response.blob());
            const link = document.createElement('a');
            link.href = url;
            link.download = `prepai-simulado-${simulation.id}.pdf`;
            link.click();
            window.setTimeout(() => URL.revokeObjectURL(url), 30_000);
            setPdfState('success');
        } catch {
            setPdfState('error');
        }
    }

    return <Layout title="Simulado gerado">
        <Heading title={state === 'ready' ? 'Seu simulado está pronto' : 'Detalhes do simulado'} description={`${simulation.competition} · ${simulation.year}`} />
        <section className="card summary-card">
            <div className="tile-icon tone-green"><CheckCircle2 size={24} /></div>
            <h2>{simulation.notice}</h2>
            {simulation.demo && <span className="pill pill-brand">Material demonstrativo</span>}
            <div className="stats-grid">
                <Stat Icon={ListChecks} label="Questões" value={simulation.total} />
                <Stat Icon={Clock3} label="Duração estimada" value={duration(simulation.duration)} tone="rose" />
                <Stat Icon={BookOpen} label="Matérias" value={simulation.subjects.length} tone="green" />
            </div>
            <ul className="tags">{simulation.subjects.map((subject) => <li key={subject}>{subject}</li>)}</ul>
            {state === 'ready' && <NoticeBox>O cronômetro começa ao iniciar a prova. O PDF de estudo inclui o gabarito em uma página separada.</NoticeBox>}
            {(pdfState === 'error' || errors.pdf) && <NoticeBox type="error">O PDF não pôde ser gerado. Tente novamente pelo botão Baixar PDF.</NoticeBox>}
            {pdfState === 'success' && <NoticeBox type="success">PDF baixado.</NoticeBox>}
            <div className="actions">
                {state === 'ready' && <Action disabled={form.processing} onClick={() => form.post(`${path}/iniciar`)}><Play size={18} /> {form.processing ? 'Iniciando…' : 'Iniciar simulado'}</Action>}
                {state === 'started' && <Action href={`${path}/prova`}>Continuar simulado</Action>}
                {state === 'submitted' && <Action href={`${path}/resultado`}>Abrir resultado</Action>}
                {state !== 'started' && <Action secondary disabled={pdfState === 'loading'} onClick={download}><Download size={18} /> {pdfState === 'loading' ? 'Gerando PDF…' : 'Baixar PDF'}</Action>}
            </div>
        </section>
    </Layout>;
}
