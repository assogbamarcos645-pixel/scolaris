import React, { useState, useEffect } from 'react';
import { useNavigate, useLocation } from 'react-router-dom';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { useAuth } from '../context/AuthContext';
import { api } from '../lib/api';
import { Input } from '../components/ui/Input';
import { Button } from '../components/ui/Button';
import { CaptchaWidget } from '../components/auth/CaptchaWidget';
import { AlertCircle, ShieldCheck, ArrowLeft } from 'lucide-react';

const loginSchema = z.object({
  email: z.string().min(1, 'L\'adresse e-mail est obligatoire').email('Adresse e-mail invalide'),
  password: z.string().min(1, 'Le mot de passe est obligatoire'),
});

type LoginFormData = z.infer<typeof loginSchema>;

interface CaptchaConfig {
  enabled: boolean;
  driver: 'turnstile' | 'recaptcha' | 'none';
  site_key: string | null;
}

export const ConnexionPage: React.FC = () => {
  const { login } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const [serverError, setServerError] = useState<string | null>(null);
  const [captchaConfig, setCaptchaConfig] = useState<CaptchaConfig>({
    enabled: false,
    driver: 'none',
    site_key: null,
  });
  const [captchaToken, setCaptchaToken] = useState<string | null>(null);

  // État étape 2FA
  const [challengeToken, setChallengeToken] = useState<string | null>(null);
  const [twoFactorCode, setTwoFactorCode] = useState('');
  const [verifying2FA, setVerifying2FA] = useState(false);

  const from = (location.state as any)?.from?.pathname;

  useEffect(() => {
    let active = true;
    Promise.resolve(api.get('/auth/config'))
      .then((res) => {
        if (active && res?.data?.captcha) {
          setCaptchaConfig(res.data.captcha);
        }
      })
      .catch(() => {
        // Silencieux si hors ligne ou en test unitaire
      });
    return () => {
      active = false;
    };
  }, []);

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

  const redirectAfterLogin = (user: any) => {
    if (from && from !== '/connexion') {
      navigate(from, { replace: true });
    } else if (user.role === 'admin') {
      navigate('/admin', { replace: true });
    } else if (user.role === 'enseignant') {
      navigate('/enseignant', { replace: true });
    } else if (user.role === 'parent') {
      navigate('/parent', { replace: true });
    } else {
      navigate('/directeur', { replace: true });
    }
  };

  const onSubmit = async (data: LoginFormData) => {
    setServerError(null);

    if (captchaConfig.enabled && !captchaToken) {
      setServerError('Veuillez valider la vérification anti-bot avant de continuer.');
      return;
    }

    try {
      const payload = captchaConfig.enabled
        ? { ...data, captcha_token: captchaToken }
        : data;

      const response = await api.post('/login', payload);

      if (response.data?.requires_2fa && response.data?.challenge_token) {
        setChallengeToken(response.data.challenge_token);
        setTwoFactorCode('');
        return;
      }

      const { token, user } = response.data;
      login(token, user);
      redirectAfterLogin(user);
    } catch (err: any) {
      setServerError(err.message || 'Identifiants incorrects. Veuillez réessayer.');
      setCaptchaToken(null);
    }
  };

  const handleVerify2FA = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!challengeToken || !twoFactorCode.trim()) return;

    setServerError(null);
    setVerifying2FA(true);
    try {
      const response = await api.post('/2fa/verify', {
        challenge_token: challengeToken,
        code: twoFactorCode.trim(),
      });
      const { token, user } = response.data;
      login(token, user);
      redirectAfterLogin(user);
    } catch (err: any) {
      setServerError(err.message || 'Code de vérification invalide.');
    } finally {
      setVerifying2FA(false);
    }
  };

  return (
    <div className="min-h-screen bg-slate-50 flex flex-col justify-center items-center p-4">
      <div className="w-full max-w-md">
        {/* En-tête Logo & Slogan */}
        <div className="text-center mb-8">
          <div className="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-primary-600 text-white font-black text-2xl shadow-lg shadow-primary-500/20 mb-4">
            S
          </div>
          <h1 className="text-2xl font-bold text-slate-900 tracking-tight">Scolaris</h1>
          <p className="text-sm text-slate-500 mt-1">La gestion scolaire, simplement.</p>
        </div>

        {/* Formulaire */}
        <div className="bg-white border border-slate-200/80 rounded-2xl shadow-sm p-6 sm:p-8">
          {!challengeToken ? (
            <>
              <div className="mb-6">
                <h2 className="text-lg font-semibold text-slate-900">Connexion à votre espace</h2>
                <p className="text-xs text-slate-500 mt-1">
                  Saisissez vos identifiants pour accéder à votre tableau de bord.
                </p>
              </div>

              {serverError && (
                <div
                  role="alert"
                  className="mb-5 p-3.5 rounded-lg bg-red-50 border border-red-200 flex items-start gap-2.5 text-xs text-red-700"
                >
                  <AlertCircle className="w-4 h-4 text-red-500 flex-shrink-0 mt-0.5" />
                  <span>{serverError}</span>
                </div>
              )}

              <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
                <Input
                  label="Adresse e-mail"
                  type="email"
                  autoComplete="email"
                  placeholder="directeur@ecole.bj"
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

                {captchaConfig.enabled && (
                  <CaptchaWidget
                    driver={captchaConfig.driver}
                    siteKey={captchaConfig.site_key}
                    onVerify={(t) => setCaptchaToken(t)}
                    onExpire={() => setCaptchaToken(null)}
                  />
                )}

                <div className="pt-2">
                  <Button type="submit" className="w-full" isLoading={isSubmitting} size="lg">
                    Se connecter
                  </Button>
                </div>
              </form>
            </>
          ) : (
            <>
              <div className="mb-6">
                <div className="inline-flex items-center gap-2 text-primary-700 mb-2">
                  <ShieldCheck className="w-5 h-5" />
                  <span className="text-xs font-semibold uppercase tracking-wider">
                    Double Authentification
                  </span>
                </div>
                <h2 className="text-lg font-semibold text-slate-900">Vérification en 2 étapes</h2>
                <p className="text-xs text-slate-500 mt-1">
                  Saisissez le code à 6 chiffres généré par votre application Authenticator (ou un code de secours).
                </p>
              </div>

              {serverError && (
                <div
                  role="alert"
                  className="mb-5 p-3.5 rounded-lg bg-red-50 border border-red-200 flex items-start gap-2.5 text-xs text-red-700"
                >
                  <AlertCircle className="w-4 h-4 text-red-500 flex-shrink-0 mt-0.5" />
                  <span>{serverError}</span>
                </div>
              )}

              <form onSubmit={handleVerify2FA} className="space-y-4">
                <Input
                  label="Code de vérification (6 chiffres ou code de secours)"
                  type="text"
                  autoComplete="one-time-code"
                  placeholder="123456"
                  value={twoFactorCode}
                  onChange={(e) => setTwoFactorCode(e.target.value)}
                  required
                />

                <div className="pt-2 space-y-2">
                  <Button type="submit" className="w-full" isLoading={verifying2FA} size="lg">
                    Vérifier et se connecter
                  </Button>
                  <Button
                    type="button"
                    variant="ghost"
                    className="w-full"
                    onClick={() => {
                      setChallengeToken(null);
                      setServerError(null);
                    }}
                  >
                    <ArrowLeft className="w-4 h-4" />
                    Retour à la connexion
                  </Button>
                </div>
              </form>
            </>
          )}
        </div>

        {/* Footer */}
        <p className="text-center text-xs text-slate-400 mt-6">
          © {new Date().getFullYear()} Scolaris — Plateforme de gestion scolaire sécurisée.
        </p>
      </div>
    </div>
  );
};
