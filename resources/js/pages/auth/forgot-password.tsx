import { Link, useForm } from '@inertiajs/react';
import { AuthLayout } from '../../components/auth';
import { Action, Input, NoticeBox } from '../../components/ui';

export default function Forgot({ status }: { status?: string }) {
    const form = useForm({ email: '' });
    return <AuthLayout title="Recuperar senha" description="Informe o e-mail usado no cadastro.">
        {status && <NoticeBox type="success">{status}</NoticeBox>}
        <form className="form-stack" onSubmit={(e) => { e.preventDefault(); form.post('/forgot-password'); }}>
            <Input id="email" label="E-mail" type="email" autoComplete="email" required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
            <Action type="submit" disabled={form.processing}>{form.processing ? 'Enviando…' : 'Enviar link de recuperação'}</Action>
        </form>
        <p className="auth-footer"><Link className="text-link" href="/login">Voltar para entrar</Link></p>
    </AuthLayout>;
}
