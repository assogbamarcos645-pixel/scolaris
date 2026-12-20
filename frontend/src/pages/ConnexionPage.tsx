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
  Sun,
  Moon,
  Monitor,
  CheckCircle2,
  ArrowRight,
} from 'lucide-react';

const loginSchema = z.object({
  email: z.string().min(1, "L'adresse e-mail est obligatoire").email('Adresse e-mail invalide'),
  password: z.string().min(1, 'Le mot de passe est obligatoire'),
});

type LoginFormData = z.infer<typeof loginSchema>;

interface CaptchaConfig {
  enabled: boolean;
  driver: 'turnstile' | 'recaptcha' | 'none';
  site_key: string | null;
}

const ESPACES = ['Direction', 'Censeur & Vie scolaire', 'Enseignants', 'Parents', 'Élèves'];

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

  // Étape double authentification (2FA)
  const [challengeToken, setChallengeToken] = useState<string | null>(null);
  const [twoFactorCode, setTwoFactorCode] = useState('');
  const [verifying2FA, setVerifying2FA] = useState(false);
  const [demoLoading, setDemoLoading] = useState<string | null>(null);

  const handleDemoLogin = async (role: 'directeur' | 'enseignant' | 'parent' | 'eleve') => {
    setServerError(null);
    setDemoLoading(role);
    try {
      const res = await api.post('/auth/demo', { role });
      const { token, user } = res.data;
      if (token && user) {
        localStorage.setItem('scolaris_token', token);
        localStorage.setItem('scolaris_user', JSON.stringify(user));
        window.location.href =
          user.role === 'enseignant'
            ? '/enseignant'
            : user.role === 'parent'
              ? '/parent'
              : user.role === 'eleve'
                ? '/eleve'
                : '/directeur';
      }
    } catch (err: any) {
      setServerError(err?.message || 'Mode démonstration indisponible pour ce profil.');
    } finally {
      setDemoLoading(null);
    }
  };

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

  const themeLabel = mode === 'auto' ? 'Auto' : resolvedTheme === 'dark' ? 'Sombre' : 'Clair';

  return (
    <div className="min-h-screen flex flex-col lg:flex-row bg-[#faf6f3] dark:bg-[#0b0e20] transition-colors duration-200">
      {/* Colonne gauche éditoriale Scolaris (46% sur desktop) */}
      <aside className="scolaris-brand-panel hidden lg:flex lg:w-[46%] xl:w-[44%] flex-col justify-between text-white p-10 xl:p-14 border-r border-[#1f268f] dark:border-[#252d5c]">
        {/* En-tête marque */}
        <div className="relative z-10 flex items-center justify-between">
          <Link to="/" className="inline-flex items-center gap-3 group">
            <ScolarisLogo size="md" theme="dark" />
            <div>
              <span className="font-display text-lg font-extrabold tracking-tight text-white block leading-none">
                Scolaris
              </span>
              <span className="text-[11px] uppercase tracking-[0.16em] text-[#EE9B29] font-semibold mt-1 block">
                Portail Éducatif
              </span>
            </div>
          </Link>

          <span className="text-[11px] font-medium text-white/75 px-2.5 py-1 rounded-full border border-white/15 bg-white/[0.06]">
            République du Bénin
          </span>
        </div>

        {/* Message central éditorial */}
        <div className="relative z-10 my-auto py-10 max-w-md space-y-7">
          <div className="space-y-4">
            <div className="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.14em] text-[#EE9B29]">
              <span className="w-6 h-[2px] bg-[#FF6624]" />
              <span>Accès unifié</span>
            </div>

            <h1 className="font-display text-[32px] xl:text-[38px] font-extrabold leading-[1.12] tracking-tight text-white">
              La gestion scolaire, simplement.
            </h1>

            <p className="text-[15px] leading-relaxed text-white/80">
              Connectez-vous à votre établissement pour piloter la scolarité, suivre les résultats,
              consulter les bulletins officiels et échanger avec ScolaBot.
            </p>
          </div>

          {/* Liste sobre des engagements clés */}
          <ul className="space-y-3 pt-2 border-t border-white/15">
            <li className="flex items-start gap-2.5 text-[13px] text-white/90">
              <CheckCircle2 className="w-4 h-4 text-[#EE9B29] shrink-0 mt-0.5" />
              <span>Bulletins officiels conformes à l&apos;arrêté MESTFP 2024 et scellés par QR Code.</span>
            </li>
            <li className="flex items-start gap-2.5 text-[13px] text-white/90">
              <CheckCircle2 className="w-4 h-4 text-[#FF6624] shrink-0 mt-0.5" />
              <span>Suivi transparent de la scolarité en FCFA, reçus PDF et relances maîtrisées.</span>
            </li>
            <li className="flex items-start gap-2.5 text-[13px] text-white/90">
              <CheckCircle2 className="w-4 h-4 text-[#EE9B29] shrink-0 mt-0.5" />
              <span>Isolation stricte par établissement et protection par double authentification.</span>
            </li>
          </ul>

          {/* Bandeau des 5 espaces desservis */}
          <div className="pt-2">
            <p className="text-[11px] uppercase tracking-[0.14em] text-white/60 font-semibold mb-2.5">
              Espaces disponibles depuis ce portail
            </p>
            <div className="flex flex-wrap gap-1.5">
              {ESPACES.map((espace) => (
                <span
                  key={espace}
                  className="px-2.5 py-1 rounded-md text-[11px] font-medium bg-white/[0.08] border border-white/15 text-white/90"
                >
                  {espace}
                </span>
              ))}
            </div>
          </div>
        </div>

        {/* Pied de colonne */}
        <div className="relative z-10 flex items-center justify-between text-xs text-white/60 pt-4 border-t border-white/10">
          <span>© {new Date().getFullYear()} Scolaris</span>
          <span>Collèges, Lycées &amp; Écoles</span>
        </div>
      </aside>

      {/* Colonne droite : barre utilitaire + formulaire centré sans chevauchement */}
      <main className="flex-1 flex flex-col justify-between min-h-screen px-5 py-6 sm:px-10 sm:py-8 bg-[#faf6f3] dark:bg-[#0b0e20] transition-colors duration-200">
        {/* Barre supérieure */}
        <header className="w-full max-w-[460px] lg:max-w-none mx-auto flex items-center justify-between gap-3">
          <Link
            to="/"
            className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#5a607a] hover:text-[#2329A8] dark:text-[#9aa3c7] dark:hover:text-white transition-colors"
          >
            <ArrowLeft className="w-3.5 h-3.5" />
            <span>Retour au site</span>
          </Link>

          <button
            type="button"
            onClick={cycleMode}
            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium bg-white border border-[#e5d4cb] text-[#181b2e] hover:border-[#355CF5] dark:bg-[#121733] dark:border-[#252d5c] dark:text-[#eef1fb] dark:hover:border-[#355CF5] transition-colors"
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
            <span>{themeLabel}</span>
          </button>
        </header>

        {/* Conteneur central du formulaire */}
        <div className="w-full max-w-[440px] mx-auto my-8">
          {/* En-tête mobile uniquement */}
          <div className="flex flex-col items-center text-center mb-6 lg:hidden" aria-hidden="true">
            <div className="flex items-center gap-2.5 mb-1">
              <ScolarisLogo size="md" theme={resolvedTheme === 'dark' ? 'dark' : 'light'} />
              <span className="font-display text-xl font-extrabold text-[#2329A8] dark:text-white">
                Portail Scolaris
              </span>
            </div>
          </div>

          {/* Carte formulaire */}
          <div className="rounded-2xl overflow-hidden bg-white border border-[#e5d4cb] dark:bg-[#121733] dark:border-[#252d5c]">
            {/* Filet supérieur de marque */}
            <div className="h-1 w-full bg-gradient-to-r from-[#2329A8] via-[#355CF5] to-[#FF6624]" />

            <div className="p-6 sm:p-9">
              {!challengeToken ? (
                <>
                  <div className="mb-6">
                    <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#FF6624] mb-1">
                      Espace personnel
                    </p>
                    <h2 className="font-display text-2xl font-extrabold tracking-tight text-[#181b2e] dark:text-white">
                      Connexion
                    </h2>
                    <p className="text-sm text-[#5a607a] dark:text-[#9aa3c7] mt-1.5">
                      Saisissez vos identifiants pour accéder à votre espace.
                    </p>
                  </div>

                  {serverError && (
                    <div
                      role="alert"
                      className="mb-5 p-3.5 rounded-xl bg-[#fff1eb] dark:bg-[#2a1814] border border-[#FF6624]/40 flex items-start gap-2.5 text-xs text-[#d94e12] dark:text-[#ff9b73]"
                    >
                      <AlertCircle className="w-4 h-4 text-[#FF6624] shrink-0 mt-0.5" />
                      <span>{serverError}</span>
                    </div>
                  )}

                  <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
                    <Input
                      label="Adresse e-mail"
                      type="email"
                      autoComplete="email"
                      placeholder="nom@etablissement.bj"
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
                          className="p-1 rounded text-[#8a8fa8] hover:text-[#2329A8] dark:text-[#9aa3c7] dark:hover:text-white focus:outline-none"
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
                      <Button type="submit" className="w-full min-h-[46px]" isLoading={isSubmitting} size="lg">
                        <span>Se connecter</span>
                        <ArrowRight className="w-4 h-4" />
                      </Button>
                    </div>
                  </form>

                  <div className="mt-6 pt-5 border-t border-[#f2e7e1] dark:border-[#1e254d] flex items-start gap-2.5 text-xs leading-relaxed text-[#5a607a] dark:text-[#9aa3c7]">
                    <ShieldCheck className="w-4 h-4 text-[#355CF5] dark:text-[#8aa4ff] shrink-0 mt-0.5" />
                    <span>
                      Votre espace (Direction, Enseignant, Parent ou Élève) s&apos;ouvre automatiquement selon votre profil.
                    </span>
                  </div>
                </>
              ) : (
                <>
                  <div className="mb-6">
                    <div className="inline-flex items-center justify-center w-11 h-11 rounded-xl bg-[#eef2ff] dark:bg-[#1a2147] text-[#2329A8] dark:text-[#8aa4ff] mb-3">
                      <ShieldCheck className="w-6 h-6" />
                    </div>
                    <h2 className="font-display text-2xl font-extrabold tracking-tight text-[#181b2e] dark:text-white">
                      Vérification en 2 étapes
                    </h2>
                    <p className="text-sm text-[#5a607a] dark:text-[#9aa3c7] mt-1.5">
                      Saisissez le code à 6 chiffres de votre application Authenticator ou un code de secours.
                    </p>
                  </div>

                  {serverError && (
                    <div
                      role="alert"
                      className="mb-5 p-3.5 rounded-xl bg-[#fff1eb] dark:bg-[#2a1814] border border-[#FF6624]/40 flex items-start gap-2.5 text-xs text-[#d94e12] dark:text-[#ff9b73]"
                    >
                      <AlertCircle className="w-4 h-4 text-[#FF6624] shrink-0 mt-0.5" />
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
                      className="min-h-[46px] text-center font-mono text-base tracking-[0.28em]"
                      required
                    />

                    <div className="pt-2 space-y-2.5">
                      <Button type="submit" className="w-full min-h-[46px]" isLoading={verifying2FA} size="lg">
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
          </div>

          {/* Mode démo public 1 clic */}
          <div className="mt-5 p-4 rounded-2xl bg-white/80 dark:bg-[#121733]/80 border border-[#e5d8d0] dark:border-[#252d5c] space-y-2.5">
            <p className="text-[11px] font-bold uppercase tracking-wider text-center text-[#5a607a] dark:text-[#9aa3c7]">
              Essayer Scolaris en 1 clic (Mode démo)
            </p>
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-2">
              {([
                { id: 'directeur', label: 'Directeur' },
                { id: 'enseignant', label: 'Enseignant' },
                { id: 'parent', label: 'Parent' },
                { id: 'eleve', label: 'Élève' },
              ] as const).map((r) => (
                <button
                  key={r.id}
                  type="button"
                  disabled={demoLoading !== null}
                  onClick={() => handleDemoLogin(r.id)}
                  className="px-2.5 py-2 rounded-lg text-xs font-semibold border border-[#e5d8d0] dark:border-[#252d5c] bg-[#faf6f3] dark:bg-[#1a2147] text-[#181b2e] dark:text-[#eef1fb] hover:border-[#2329A8] hover:text-[#2329A8] dark:hover:text-[#8aa4ff] transition-colors disabled:opacity-50"
                >
                  {demoLoading === r.id ? 'Connexion...' : r.label}
                </button>
              ))}
            </div>
          </div>

          {/* Lien discret d'aide */}
          <p className="text-center text-xs text-[#5a607a] dark:text-[#9aa3c7] mt-5">
            Besoin d&apos;aide ou d&apos;un accès pour votre établissement ?{' '}
            <Link
              to="/contact"
              className="font-semibold text-[#355CF5] dark:text-[#8aa4ff] hover:underline"
            >
              Contactez l&apos;équipe Scolaris
            </Link>
          </p>
        </div>

        {/* Pied discret */}
        <footer className="w-full max-w-[460px] lg:max-w-none mx-auto flex items-center justify-between text-[11px] text-[#848aa3] dark:text-[#7c85ab]">
          <span>Connexion chiffrée HTTPS</span>
          <Link to="/faq" className="hover:text-[#2329A8] dark:hover:text-white transition-colors">
            Questions fréquentes
          </Link>
        </footer>
      </main>
    </div>
  );
};
