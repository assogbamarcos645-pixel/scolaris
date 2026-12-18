import React, { useState, useEffect } from 'react';
import { useSearchParams } from 'react-router-dom';
import { Phone, Mail, MapPin, MessageCircle, Send, CheckCircle2, Clock } from 'lucide-react';
import { api } from '../../lib/api';
import { Button } from '../../components/ui/Button';
import { Input } from '../../components/ui/Input';

export const ContactPage: React.FC = () => {
  const [searchParams] = useSearchParams();
  const initialMotif = searchParams.get('motif') || 'demo';
  const initialFormule = searchParams.get('formule') || '';

  const [nom, setNom] = useState('');
  const [email, setEmail] = useState('');
  const [telephone, setTelephone] = useState('');
  const [etablissement, setEtablissement] = useState('');
  const [motif, setMotif] = useState(
    ['demo', 'devis', 'support', 'partenariat', 'autre'].includes(initialMotif) ? initialMotif : 'demo'
  );
  const [formule, setFormule] = useState(initialFormule);
  const [message, setMessage] = useState('');
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [confirmation, setConfirmation] = useState<{ message: string; reference?: string } | null>(null);

  useEffect(() => {
    const m = searchParams.get('motif');
    const f = searchParams.get('formule');
    if (m && ['demo', 'devis', 'support', 'partenariat', 'autre'].includes(m)) {
      setMotif(m);
    }
    if (f) {
      setFormule(f);
    }
  }, [searchParams]);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setErrorMsg(null);
    setIsSubmitting(true);

    try {
      const res = await api.post('/contact', {
        nom,
        email,
        telephone: telephone || undefined,
        etablissement: etablissement || undefined,
        motif,
        formule: formule || undefined,
        message,
      });
      setConfirmation({
        message: res.data?.message || 'Votre message a bien été envoyé.',
        reference: res.data?.reference,
      });
      setNom('');
      setEmail('');
      setTelephone('');
      setEtablissement('');
      setMessage('');
    } catch (err: any) {
      setErrorMsg(err?.message || 'Impossible d\'envoyer le formulaire. Vérifiez vos champs et réessayez.');
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="bg-white dark:bg-[#0b0e20] text-[#181b2e] dark:text-[#eef1ff]">
      {/* Hero sombre institutionnel */}
      <section className="relative overflow-hidden bg-[#090d2e] text-white">
        <div
          className="absolute inset-0 pointer-events-none"
          style={{
            background:
              'radial-gradient(circle at 80% 25%, rgba(53, 92, 245, 0.34) 0%, transparent 50%), linear-gradient(135deg, #070b26 0%, #101754 50%, #1e2894 100%)',
          }}
        />
        <div
          className="absolute inset-0 pointer-events-none opacity-[0.06]"
          style={{
            backgroundImage:
              'linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px)',
            backgroundSize: '48px 48px',
          }}
        />

        <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24">
          <div className="max-w-3xl space-y-5">
            <div className="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-white/[0.08] border border-white/20 text-xs font-semibold text-[#EE9B29]">
              <span>Contact · Équipe basée au Bénin</span>
            </div>
            <h1 className="font-display text-3xl sm:text-5xl font-extrabold tracking-[-0.03em] leading-[1.08] text-white">
              Parlons de votre{' '}
              <span className="bg-gradient-to-r from-[#7dd3fc] via-[#fde68a] to-[#EE9B29] bg-clip-text text-transparent">
                établissement.
              </span>
            </h1>
            <p className="text-[15.5px] text-white/75 leading-relaxed">
              Demandez une démonstration guidée, un devis sur mesure en FCFA ou une réponse
              technique. Notre équipe à Cotonou vous répond sous 24 heures ouvrées.
            </p>
          </div>
        </div>
      </section>

      {/* Coordonnées + Formulaire */}
      <section className="py-16 lg:py-24 bg-[#f6f8fc] dark:bg-[#0f142e]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
          {/* Colonne gauche : Photo + Coordonnées + WhatsApp */}
          <div className="lg:col-span-4 space-y-6">
            <figure className="rounded-3xl overflow-hidden bg-white dark:bg-[#141a3a] scolaris-elev-card">
              <img
                src="/images/benin-campus-calavi.jpg"
                alt="Campus éducatif au Bénin"
                className="w-full h-48 object-cover"
                loading="lazy"
              />
            </figure>

            <div className="rounded-3xl bg-white dark:bg-[#141a3a] p-6 space-y-4 scolaris-elev-card">
              <p className="text-xs font-bold uppercase tracking-wider text-[#2329A8] dark:text-[#93c5fd]">
                Coordonnées directes
              </p>
              <div className="space-y-3 text-sm">
                <a
                  href="tel:+2290197000001"
                  className="flex items-center gap-3 font-semibold text-[#181b2e] dark:text-white hover:text-[#2329A8]"
                >
                  <Phone className="w-4 h-4 text-[#355CF5]" />
                  <span>+229 01 97 00 00 01</span>
                </a>
                <a
                  href="mailto:contact@scolaris.bj"
                  className="flex items-center gap-3 font-semibold text-[#181b2e] dark:text-white hover:text-[#2329A8]"
                >
                  <Mail className="w-4 h-4 text-[#355CF5]" />
                  <span>contact@scolaris.bj</span>
                </a>
                <p className="flex items-center gap-3 text-xs text-[#5a607a] dark:text-[#b4bddf]">
                  <MapPin className="w-4 h-4 text-[#FF6624]" />
                  <span>Cotonou, Littoral — République du Bénin</span>
                </p>
                <p className="flex items-center gap-3 text-xs text-[#5a607a] dark:text-[#b4bddf]">
                  <Clock className="w-4 h-4 text-[#EE9B29]" />
                  <span>Lun – Sam · 08h00 – 19h00 (WAT)</span>
                </p>
              </div>

              <a
                href="https://wa.me/2290197000001?text=Bonjour%20Scolaris%20B%C3%A9nin%2C%20je%20souhaite%20une%20d%C3%A9monstration."
                target="_blank"
                rel="noreferrer"
                className="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-[#25D366] hover:bg-[#1fb857] text-white text-sm font-bold transition-colors"
              >
                <MessageCircle className="w-4 h-4" />
                Écrire sur WhatsApp
              </a>
            </div>
          </div>

          {/* Colonne droite : Formulaire */}
          <div className="lg:col-span-8">
            <div className="rounded-3xl bg-white dark:bg-[#141a3a] p-7 sm:p-10 scolaris-elev-card">
              {confirmation ? (
                <div className="py-10 text-center space-y-4">
                  <div className="w-14 h-14 rounded-full bg-[#dcfce7] text-[#15803d] flex items-center justify-center mx-auto">
                    <CheckCircle2 className="w-7 h-7" />
                  </div>
                  <h2 className="font-display text-2xl font-extrabold text-[#181b2e] dark:text-white">
                    Demande enregistrée
                  </h2>
                  <p className="text-sm text-[#5a607a] dark:text-[#b4bddf] max-w-md mx-auto">
                    {confirmation.message}
                  </p>
                  {confirmation.reference && (
                    <p className="text-xs font-mono font-bold text-[#2329A8] dark:text-[#93c5fd]">
                      Référence : {confirmation.reference}
                    </p>
                  )}
                  <button
                    type="button"
                    onClick={() => setConfirmation(null)}
                    className="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#2329A8] text-white text-xs font-bold"
                  >
                    Envoyer une autre demande
                  </button>
                </div>
              ) : (
                <form onSubmit={handleSubmit} className="space-y-5">
                  <div>
                    <h2 className="font-display text-2xl font-extrabold text-[#181b2e] dark:text-white">
                      Demander une démonstration ou un devis
                    </h2>
                    <p className="mt-1 text-sm text-[#5a607a] dark:text-[#b4bddf]">
                      Remplissez ce formulaire, un conseiller basé à Cotonou vous rappelle rapidement.
                    </p>
                  </div>

                  {errorMsg && (
                    <div className="p-3.5 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900 text-xs font-medium text-red-700 dark:text-red-300">
                      {errorMsg}
                    </div>
                  )}

                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <Input
                      label="Nom et prénoms *"
                      value={nom}
                      onChange={(e) => setNom(e.target.value)}
                      required
                      placeholder="Ex. : M. Jean-Baptiste KOUSSOU"
                    />
                    <Input
                      label="Adresse e-mail *"
                      type="email"
                      value={email}
                      onChange={(e) => setEmail(e.target.value)}
                      required
                      placeholder="direction@moncollege.bj"
                    />
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <Input
                      label="Téléphone / WhatsApp"
                      value={telephone}
                      onChange={(e) => setTelephone(e.target.value)}
                      placeholder="+229 01 97 00 00 00"
                    />
                    <Input
                      label="Nom de l'établissement"
                      value={etablissement}
                      onChange={(e) => setEtablissement(e.target.value)}
                      placeholder="Ex. : Collège Privé Les Cocotiers"
                    />
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-semibold text-[#181b2e] dark:text-[#e2e7ff] mb-1.5">
                        Objet de la demande
                      </label>
                      <select
                        value={motif}
                        onChange={(e) => setMotif(e.target.value)}
                        className="w-full px-3.5 py-2.5 rounded-xl border border-[#dce2f0] dark:border-[#2a3466] bg-white dark:bg-[#101531] text-sm text-[#181b2e] dark:text-white focus:outline-none focus:border-[#355CF5]"
                      >
                        <option value="demo">Demander une démonstration</option>
                        <option value="devis">Demander un devis en FCFA</option>
                        <option value="support">Support technique</option>
                        <option value="partenariat">Partenariat institutionnel</option>
                        <option value="autre">Autre demande</option>
                      </select>
                    </div>
                    <Input
                      label="Formule souhaitée (optionnel)"
                      value={formule}
                      onChange={(e) => setFormule(e.target.value)}
                      placeholder="Ex. : Professionnel"
                    />
                  </div>

                  <div>
                    <label className="block text-xs font-semibold text-[#181b2e] dark:text-[#e2e7ff] mb-1.5">
                      Votre message *
                    </label>
                    <textarea
                      rows={4}
                      required
                      value={message}
                      onChange={(e) => setMessage(e.target.value)}
                      placeholder="Précisez votre ville au Bénin, le nombre approximatif d'élèves et vos besoins prioritaires..."
                      className="w-full px-3.5 py-2.5 rounded-xl border border-[#dce2f0] dark:border-[#2a3466] bg-white dark:bg-[#101531] text-sm text-[#181b2e] dark:text-white focus:outline-none focus:border-[#355CF5]"
                    />
                  </div>

                  <Button
                    type="submit"
                    isLoading={isSubmitting}
                    className="w-full sm:w-auto px-8 py-3 rounded-full bg-[#2329A8] hover:bg-[#1b2085] text-white font-bold"
                  >
                    <Send className="w-4 h-4 mr-2" />
                    Envoyer la demande
                  </Button>
                </form>
              )}
            </div>
          </div>
        </div>
      </section>
    </div>
  );
};
