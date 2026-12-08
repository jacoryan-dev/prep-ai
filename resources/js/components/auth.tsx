import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Brand } from './ui';

export function AuthLayout({ title, description, children }: { title: string; description: string; children: ReactNode }) {
    return <main className="auth-shell">
        <Head title={title} />
        <section className="auth-side" aria-label="Sobre a PrepAI">
            <Link href="/login"><Brand light /></Link>
            <div className="auth-figure" aria-hidden="true" />
            <div className="auth-intro"><h2>Simulados para concursos jurídicos</h2><p>Monte a prova, acompanhe seu desempenho e revise as questões que errou.</p></div>
        </section>
        <section className="auth-main">
            <div className="auth-card">
                <div className="auth-mobile-brand"><Link href="/login"><Brand /></Link></div>
                <h1>{title}</h1><p className="auth-description">{description}</p>
                {children}
            </div>
        </section>
    </main>;
}
