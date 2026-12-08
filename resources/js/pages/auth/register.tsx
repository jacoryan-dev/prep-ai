import { Link, useForm } from '@inertiajs/react';
import { AuthLayout } from '../../components/auth';
import { Action, Input } from '../../components/ui';

export default function Register() {
    const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });
    return <AuthLayout title="Criar conta" description="Cadastre-se para montar seu primeiro simulado.">
        <form className="form-stack" onSubmit={(e) => { e.preventDefault(); form.post('/register'); }}>
            <Input id="name" label="Nome completo" autoComplete="name" required value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} error={form.errors.name} />
            <Input id="email" label="E-mail" type="email" autoComplete="email" required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
            <Input id="password" label="Senha" type="password" autoComplete="new-password" minLength={8} required hint="Use pelo menos 8 caracteres." value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} error={form.errors.password} />
            <Input id="password_confirmation" label="Confirmar senha" type="password" autoComplete="new-password" required value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} />
            <Action type="submit" disabled={form.processing}>{form.processing ? 'Criando conta…' : 'Criar conta'}</Action>
        </form>
        <p className="auth-footer">Já tem conta? <Link className="text-link" href="/login">Entrar</Link></p>
    </AuthLayout>;
}
