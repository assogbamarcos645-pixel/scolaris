import React, { useState, useEffect } from 'react';
import { Link, useNavigate, useLocation } from 'react-router-dom';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { useAuth } from '../context/AuthContext';
import { useOptionalTheme } from '../context/ThemeContext';
import { api } from '../lib/api';
import { Input } from '../components/ui/Input';
import { Button } from '../components/ui/Button';
import { ScolarisLogo } from '../components/ui/ScolarisLogo';
import { CaptchaWidget } from '../components/auth/CaptchaWidget';
import {
  AlertCircle,
  ShieldCheck,
  ArrowLeft,
  Mail,
  Lock,
  Eye,
  EyeOff,
  FileCheck2,
  Wallet,
  QrCode,
  Sun,
  Moon,
  Monitor,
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
  const { mode, resolvedTheme, cycleMode } = useOptionalTheme();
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
    } else if (user.role === 'eleve') {
      navigate('/eleve', { replace: true });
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
    <div className="min-h-screen flex flex-col lg:flex-row bg-[#F2E7E1] dark:bg-[#0b0e20] transition-colors duration-200">
      {/* Panneau gauche Cobalt & Bleu Royal Scolaris (45%) */}
      <aside className="scolaris-brand-panel hidden lg:flex lg:w-[45%] flex-col justify-between text-white p-10 xl:p-14 dark:border-r dark:border-[#252d5c]">
        <div className="relative z-10 flex items-center gap-3">
          <ScolarisLogo size="md" theme="dark" />
          <div>
            <span className="font-display text-lg font-extrabold tracking-tight text-white block">
              Scolaris
            </span>
            <span className="text-[11px] uppercase tracking-widest text-[#EE9B29] font-semibold">
              Établissements &amp; Familles
            </span>
          </div>
        </div>

        <div className="relative z-10 my-auto py-8 max-w-md">
          <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-medium text-white/95 mb-5">
            <span className="w-1.5 h-1.5 rounded-full bg-[#FF6624]" />
            Gestion scolaire nouvelle génération
          </span>

          <h1 className="text-[30px] xl:text-[34px] font-extrabold leading-tight tracking-tight text-white mb-4">
            La gestion scolaire, simplement.
          </h1>

          <p className="text-[15px] leading-relaxed text-white/80 mb-8">
            Un seul espace clair pour la direction, le censeur, la vie scolaire, les enseignants,
            les parents et les élèves.
          </p>

          <div className="space-y-3">
            <div className="flex items-start gap-3 p-3.5 rounded-xl bg-white/[0.08] border border-white/15">
              <FileCheck2 className="w-5 h-5 text-[#EE9B29] flex-shrink-0 mt-0.5" />
              <div>
                <p className="text-xs font-semibold text-white">Bulletins &amp; Moyennes fiables</p>
                <p className="text-[11px] text-white/75 mt-0.5">
                  Calculs pondérés automatiques et snapshots PDF scellés.
                </p>
              </div>
            </div>

            <div className="flex items-start gap-3 p-3.5 rounded-xl bg-white/[0.08] border border-white/15">
              <Wallet className="w-5 h-5 text-[#FF6624] flex-shrink-0 mt-0.5" />
              <div>
                <p className="text-xs font-semibold text-white">Scolarité &amp; Reçus FCFA</p>
                <p className="text-[11px] text-white/75 mt-0.5">
                  Échéanciers, relances ciblées et journal de caisse transparent.
                </p>
              </div>
            </div>

            <div className="flex items-start gap-3 p-3.5 rounded-xl bg-white/[0.08] border border-white/15">
              <QrCode className="w-5 h-5 text-[#EE9B29] flex-shrink-0 mt-0.5" />
              <div>
                <p className="text-xs font-semibold text-white">Documents certifiés par QR Code</p>
                <p className="text-[11px] text-white/75 mt-0.5">
                  Vérification instantanée de l&apos;authenticité sur smartphone.
                </p>
              </div>
            </div>
          </div>
        </div>

        <div className="relative z-10 text-xs text-white/60">
          © {new Date().getFullYear()} Scolaris — Collèges, Lycées &amp; Écoles.
        </div>
      </aside>

      {/* Panneau droit : carte épurée sur fond sable chaud / bleu nuit en dark mode (55%) */}
      <main className="relative flex-1 flex flex-col justify-center items-center p-6 sm:p-10 bg-white lg:bg-[#F2E7E1] dark:bg-[#0b0e20] dark:lg:bg-[#0b0e20] transition-colors duration-200">
        {/* Barre supérieure discrète : retour accueil + sélecteur thème */}
        <div className="w-full max-w-[420px] lg:absolute lg:top-6 lg:right-8 lg:left-8 lg:max-w-none flex items-center justify-between mb-6 lg:mb-0">
          <Link
            to="/"
            className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#5a607a] hover:text-[#2329A8] dark:text-[#9aa3c7] dark:hover:text-white transition-colors"
          >
            <ArrowLeft className="w-3.5 h-3.5" />
            Retour au site
          </Link>

          <button
            type="button"
            onClick={cycleMode}
            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium bg-white/90 border border-[#e5d4cb] text-[#181b2e] hover:border-[#355CF5] dark:bg-[#121733] dark:border-[#252d5c] dark:text-[#eef1fb] dark:hover:border-[#355CF5] transition-colors"
            title="Changer le thème (Auto / Sombre / Clair)"
            aria-label="Changer le thème"
          >
            {mode === 'auto' ? (
              <Monitor className="w-3.5 h-3.5 text-[#355CF5] dark:text-[#8aa4ff]" />
            ) : resolvedTheme === 'dark' ? (
              <Moon className="w-3.5 h-3.5 text-[#EE9B29]" />
            ) : (
              <Sun className="w-3.5 h-3.5 text-[#FF6624]" />
            )}
            <span>{mode === 'auto' ? 'Auto' : resolvedTheme === 'dark' ? 'Sombre' : 'Clair'}</span>
          </button>
        </div>

        <div className="w-full max-w-[420px] lg:bg-white lg:border lg:border-[#e5d4cb] lg:rounded-2xl lg:p-9 dark:lg:bg-[#121733] dark:lg:border-[#252d5c]">
          {/* En-tête mobile */}
          <div className="flex items-center justify-center gap-2.5 mb-7 lg:hidden" aria-hidden="true">
            <ScolarisLogo size="md" theme={resolvedTheme === 'dark' ? 'dark' : 'light'} />
            <span className="font-display text-lg font-extrabold text-[#2329A8] dark:text-white">
              Portail Scolaris
            </span>
          </div>

          {!challengeToken ? (
            <>
              <div className="mb-6">
                <h2 className="text-[22px] font-bold tracking-tight text-[#2329A8] dark:text-white">
                  Connexion
                </h2>
                <p className="text-sm text-[#5a607a] dark:text-[#9aa3c7] mt-1">
                  Accédez à votre tableau de bord avec vos identifiants.
                </p>
              </div>

              {serverError && (
                <div
                  role="alert"
                  className="mb-5 p-3.5 rounded-[10px] bg-[#fff1eb] dark:bg-[#2a1814] border border-[#FF6624]/40 flex items-start gap-2.5 text-xs text-[#d94e12] dark:text-[#ff9b73]"
                >
                  <AlertCircle className="w-4 h-4 text-[#FF6624] flex-shrink-0 mt-0.5" />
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
                      className="text-[#8a8fa8] hover:text-[#2329A8] dark:text-[#9aa3c7] dark:hover:text-white focus:outline-none"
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

              <div className="mt-5 flex items-start gap-2.5 rounded-[10px] bg-[#F2E7E1]/80 dark:bg-[#1a2147] dark:border dark:border-[#252d5c] px-3.5 py-3 text-[12.5px] leading-snug text-[#3d3a55] dark:text-[#c7d0f0]">
                <ShieldCheck className="w-4 h-4 text-[#355CF5] dark:text-[#8aa4ff] flex-shrink-0 mt-0.5" />
                <span>
                  Espace sécurisé avec isolation stricte par établissement et double authentification (2FA).
                </span>
              </div>
            </>
          ) : (
            <>
              <div className="mb-6">
                <div className="inline-flex items-center justify-center w-11 h-11 rounded-[10px] bg-[#eef2ff] dark:bg-[#1a2147] text-[#2329A8] dark:text-[#8aa4ff] mb-3">
                  <ShieldCheck className="w-6 h-6" />
                </div>
                <h2 className="text-[22px] font-bold tracking-tight text-[#2329A8] dark:text-white">
                  Vérification en 2 étapes
                </h2>
                <p className="text-sm text-[#5a607a] dark:text-[#9aa3c7] mt-1">
                  Saisissez le code à 6 chiffres de votre application Authenticator (ou un code de secours).
                </p>
              </div>

              {serverError && (
                <div
                  role="alert"
                  className="mb-5 p-3.5 rounded-[10px] bg-[#fff1eb] dark:bg-[#2a1814] border border-[#FF6624]/40 flex items-start gap-2.5 text-xs text-[#d94e12] dark:text-[#ff9b73]"
                >
                  <AlertCircle className="w-4 h-4 text-[#FF6624] flex-shrink-0 mt-0.5" />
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
                    className="w-full inline-flex items-center justify-center gap-1.5 text-sm font-medium text-[#FF6624] hover:underline py-2"
                  >
                    <ArrowLeft className="w-4 h-4" />
                    Retour à la connexion
                  </button>
                </div>
              </form>
            </>
          )}
        </div>
      </main>
    </div>
  );
};
