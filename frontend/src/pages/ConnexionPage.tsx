import React, { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import * as z from 'zod';
import { useNavigate, useLocation } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { api } from '../lib/api';
import { Input } from '../components/ui/Input';
import { Button } from '../components/ui/Button';
import { Lock, Mail, AlertCircle, School } from 'lucide-react';

const loginSchema = z.object({
  email: z.string().min(1, 'L\'adresse e-mail est obligatoire.').email('Adresse e-mail invalide.'),
  password: z.string().min(1, 'Le mot de passe est obligatoire.'),
});

type LoginFormData = z.infer<typeof loginSchema>;

export const ConnexionPage: React.FC = () => {
  const { login } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const [serverError, setServerError] = useState<string | null>(null);

  const from = (location.state as any)?.from?.pathname;

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<LoginFormData>({
    resolver: zodResolver(loginSchema),
    defaultValues: {
      email: '',
      password: '',
    },
  });

  const onSubmit = async (data: LoginFormData) => {
    setServerError(null);
    try {
      const response = await api.post('/connexion', data);
      const { token, user } = response.data;

      login(token, user);

      // Redirection personnalisée par rôle si pas de destination explicite
      if (from && from !== '/connexion') {
        navigate(from, { replace: true });
      } else {
        switch (user.role) {
          case 'admin':
            navigate('/admin', { replace: true });
            break;
          case 'directeur':
            navigate('/directeur', { replace: true });
            break;
          case 'enseignant':
            navigate('/enseignant', { replace: true });
            break;
          case 'parent':
            navigate('/parent', { replace: true });
            break;
          default:
            navigate('/', { replace: true });
        }
      }
    } catch (err: any) {
      setServerError(err.message || 'Identifiants incorrects. Veuillez réessayer.');
    }
  };

  return (
    <div className="min-h-screen bg-slate-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
      <div className="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <div className="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-primary-600 text-white shadow-md mb-4 font-black text-2xl">
          S
        </div>
        <h2 className="text-2xl font-bold tracking-tight text-slate-900">Scolaris</h2>
        <p className="mt-1 text-sm text-slate-500 font-medium">La gestion scolaire, simplement.</p>
      </div>

      <div className="mt-8 sm:mx-auto sm:w-full sm:max-w-md px-4">
        <div className="bg-white py-8 px-6 shadow-sm border border-slate-200/80 rounded-2xl sm:px-10">
          <form className="space-y-5" onSubmit={handleSubmit(onSubmit)}>
            {serverError && (
              <div className="p-3.5 rounded-xl bg-red-50 border border-red-200 flex items-start gap-2.5 text-xs text-red-700 font-medium animate-in fade-in">
                <AlertCircle className="w-4 h-4 text-red-600 flex-shrink-0 mt-0.5" />
                <span>{serverError}</span>
              </div>
            )}

            <div className="space-y-4">
              <Input
                label="Adresse e-mail"
                type="email"
                autoComplete="email"
                placeholder="directeur@ecole.ci"
                error={errors.email?.message}
                {...register('email')}
              />

              <Input
                label="Mot de passe"
                type="password"
                autoComplete="current-password"
                placeholder="••••••••"
                error={errors.password?.message}
                {...register('password')}
              />
            </div>

            <Button type="submit" variant="primary" className="w-full mt-2" isLoading={isSubmitting}>
              Se connecter
            </Button>
          </form>

          <div className="mt-6 pt-6 border-t border-slate-100 text-center">
            <p className="text-xs text-slate-400">
              Système Scolaris sécurisé &bull; Authentification Sanctum
            </p>
          </div>
        </div>
      </div>
    </div>
  );
};
