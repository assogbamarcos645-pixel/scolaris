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
import {
  AlertCircle,
  ShieldCheck,
  ArrowLeft,
  Mail,
  Lock,
  Eye,
  EyeOff,
  GraduationCap,
} from 'lucide-react';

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
  const [showPassword, setShowPassword] = useState(false);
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
    <div className="min-h-screen flex flex-col lg:flex-row bg-white">
      {/* Panneau gauche institutionnel (50%) */}
      <aside className="auth-brand hidden lg:flex lg:w-1/2 flex-col justify-between text-white">
        <div className="benin-accent-bar relative z-10">
          <span />
          <span />
          <span />
        </div>

        <div className="relative z-10 flex-1 flex flex-col justify-center px-10 xl:px-14 max-w-xl">
          <div className="inline-flex items-center gap-3">
            <div className="w-12 h-12 rounded-[10px] bg-white/10 border border-[#c4a265]/40 flex items-center justify-center text-[#c4a265]">
              <GraduationCap className="w-6 h-6" />
            </div>
            <div>
              <span className="text-lg font-bold tracking-tight text-white block">Scolaris</span>
              <span className="text-[11px] uppercase tracking-widest text-[#c4a265] font-medium">
                Système de Gestion Scolaire
              </span>
            </div>
          </div>

          <h1 className="mt-9 mb-4 text-[28px] xl:text-[32px] font-bold leading-snug text-white">
            La gestion scolaire, simplement.
          </h1>

          <p className="text-base font-normal leading-relaxed text-white/75">
            Pilotez les inscriptions, évaluations, bulletins officiels, finances en FCFA et le suivi
            des élèves au sein d&apos;une plateforme unifiée, sécurisée et conçue pour les collèges et
            lycées.
          </p>

          <div className="mt-8 grid grid-cols-3 gap-3 border-t border-white/15 pt-6 text-xs">
            <div>
              <span className="block font-semibold text-white">Pédagogie</span>
              <span className="text-white/60">Notes &amp; Bulletins PDF</span>
            </div>
            <div>
              <span className="block font-semibold text-white">Vie scolaire</span>
              <span className="text-white/60">Appel &amp; Discipline</span>
            </div>
            <div>
              <span className="block font-semibold text-white">Documents</span>
              <span className="text-white/60">Vérification QR Code</span>
            </div>
          </div>
        </div>

        <div className="relative z-10 px-10 xl:px-14 pb-6 text-xs text-white/55">
          © {new Date().getFullYear()} Scolaris — Plateforme institutionnelle multi-établissements · République du Bénin
        </div>
      </aside>

      {/* Panneau droit : formulaire plat sur fond blanc pur (50%) */}
      <main className="flex-1 flex flex-col justify-between bg-white">
        <div className="benin-accent-bar lg:hidden">
          <span />
          <span />
          <span />
        </div>

        <div className="flex-1 flex items-center justify-center p-6 sm:p-10">
          <div className="w-full max-w-[400px]">
            {/* En-tête mobile */}
            <div className="flex flex-col items-center mb-6 lg:hidden" aria-hidden="true">
              <div className="w-12 h-12 rounded-[10px] bg-[#1b3a5c] text-[#c4a265] flex items-center justify-center mb-2.5">
                <GraduationCap className="w-6 h-6" />
              </div>
              <span className="text-sm font-semibold text-[#1b3a5c]">Portail institutionnel</span>
            </div>

            {!challengeToken ? (
              <>
                <div className="mb-6 text-center">
                  <h2 className="text-[20px] font-semibold leading-snug text-[#1f2937]">
                    Connexion
                  </h2>
                  <p className="text-sm text-[#5f6673] mt-1">
                    Saisissez vos identifiants pour accéder à votre espace.
                  </p>
                </div>

                {serverError && (
                  <div
                    role="alert"
                    className="mb-5 p-3.5 rounded-lg bg-[#fdecea] border border-[#f6cbc7] flex items-start gap-2.5 text-xs text-[#c22a20]"
                  >
                    <AlertCircle className="w-4 h-4 text-[#c22a20] flex-shrink-0 mt-0.5" />
                    <span>{serverError}</span>
                  </div>
                )}

                <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
                  <Input
                    label="Adresse e-mail"
                    type="email"
                    autoComplete="email"
                    placeholder="directeur@ecole.bj"
                    leftIcon={<Mail className="w-4 h-4" />}
                    error={errors.email?.message}
                    className="min-h-[44px]"
                    {...register('email')}
                  />

                  <Input
                    label="Mot de passe"
                    type={showPassword ? 'text' : 'password'}
                    autoComplete="current-password"
                    placeholder="••••••••"
                    leftIcon={<Lock className="w-4 h-4" />}
                    rightElement={
                      <button
                        type="button"
                        onClick={() => setShowPassword((v) => !v)}
                        className="text-[#94a3b8] hover:text-[#1b3a5c] focus:outline-none"
                        aria-label={showPassword ? 'Masquer' : 'Afficher'}
                      >
                        {showPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                      </button>
                    }
                    error={errors.password?.message}
                    className="min-h-[44px]"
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

                {/* Encadré de sécurité institutionnel (référence MND) */}
                <div className="mt-5 flex items-start gap-2.5 rounded-lg bg-[#eef2f6] px-3.5 py-3 text-[13px] leading-snug text-[#4b5563]">
                  <ShieldCheck className="w-4 h-4 text-[#1b3a5c] flex-shrink-0 mt-0.5" />
                  <span>
                    Accès réservé au personnel habilité, aux enseignants et aux parents d&apos;élèves.
                    Connexions chiffrées et protégées par double authentification (2FA).
                  </span>
                </div>
              </>
            ) : (
              <>
                <div className="mb-6 text-center">
                  <div className="inline-flex items-center justify-center w-11 h-11 rounded-[10px] bg-[#eef2f6] text-[#1b3a5c] mb-3">
                    <ShieldCheck className="w-6 h-6" />
                  </div>
                  <h2 className="text-[20px] font-semibold leading-snug text-[#1f2937]">
                    Vérification en 2 étapes
                  </h2>
                  <p className="text-sm text-[#5f6673] mt-1">
                    Saisissez le code à 6 chiffres de votre application Authenticator (ou un code de secours).
                  </p>
                </div>

                {serverError && (
                  <div
                    role="alert"
                    className="mb-5 p-3.5 rounded-lg bg-[#fdecea] border border-[#f6cbc7] flex items-start gap-2.5 text-xs text-[#c22a20]"
                  >
                    <AlertCircle className="w-4 h-4 text-[#c22a20] flex-shrink-0 mt-0.5" />
                    <span>{serverError}</span>
                  </div>
                )}

                <form onSubmit={handleVerify2FA} className="space-y-4">
                  <Input
                    label="Code de vérification"
                    type="text"
                    autoComplete="one-time-code"
                    placeholder="123456"
                    value={twoFactorCode}
                    onChange={(e) => setTwoFactorCode(e.target.value)}
                    className="min-h-[44px] text-center font-mono tracking-widest"
                    required
                  />

                  <div className="pt-2 space-y-2.5">
                    <Button type="submit" className="w-full" isLoading={verifying2FA} size="lg">
                      Vérifier et se connecter
                    </Button>
                    <button
                      type="button"
                      onClick={() => {
                        setChallengeToken(null);
                        setServerError(null);
                      }}
                      className="w-full inline-flex items-center justify-center gap-1.5 text-sm font-medium text-[#7f6232] hover:underline py-2"
                    >
                      <ArrowLeft className="w-4 h-4" />
                      Retour à la connexion
                    </button>
                  </div>
                </form>
              </>
            )}
          </div>
        </div>
      </main>
    </div>
  );
};
