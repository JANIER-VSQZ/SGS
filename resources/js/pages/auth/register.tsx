import { Head, Link, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { FormEvent } from 'react';

export default function Register() {

    const {
        data,
        setData,
        post,
        processing,
        errors,
        reset,
    } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();

        post('/register', {
            onFinish: () => reset(
                'password',
                'password_confirmation'
            ),
        });
    };

    return (
        <>
            <Head title="Registro de usuario" />

            <form
                onSubmit={submit}
                className="flex flex-col gap-6"
            >
                <div className="grid gap-6">

                    <div className="grid gap-2">
                        <Label htmlFor="name">
                            Nombre completo
                        </Label>

                        <Input
                            id="name"
                            type="text"
                            value={data.name}
                            onChange={(e) =>
                                setData('name', e.target.value)
                            }
                            required
                            autoFocus
                            autoComplete="name"
                            placeholder="Nombre completo"
                        />

                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="email">
                            Correo electrónico
                        </Label>

                        <Input
                            id="email"
                            type="email"
                            value={data.email}
                            onChange={(e) =>
                                setData('email', e.target.value)
                            }
                            required
                            autoComplete="email"
                            placeholder="correo@ejemplo.com"
                        />

                        <InputError message={errors.email} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="password">
                            Contraseña
                        </Label>

                        <Input
                            id="password"
                            type="password"
                            value={data.password}
                            onChange={(e) =>
                                setData('password', e.target.value)
                            }
                            required
                            autoComplete="new-password"
                        />

                        <InputError message={errors.password} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="password_confirmation">
                            Confirmar contraseña
                        </Label>

                        <Input
                            id="password_confirmation"
                            type="password"
                            value={data.password_confirmation}
                            onChange={(e) =>
                                setData(
                                    'password_confirmation',
                                    e.target.value
                                )
                            }
                            required
                            autoComplete="new-password"
                        />

                        <InputError
                            message={errors.password_confirmation}
                        />
                    </div>

                    <Button
                        type="submit"
                        className="mt-2 w-full"
                        disabled={processing}
                    >
                        {processing
                            ? 'Registrando...'
                            : 'Crear cuenta'}
                    </Button>

                </div>

                <div className="text-center text-sm text-muted-foreground">
                    ¿Ya tienes una cuenta?{' '}

                    <Link
                        href="/login"
                        className="underline underline-offset-4"
                    >
                        Iniciar sesión
                    </Link>
                </div>

            </form>
        </>
    );
}

Register.layout = {
    title: 'Crear una cuenta',
    description: 'Completa tus datos para registrarte en el sistema',
};