import React, { useState, useEffect } from 'react';
import { useSearchParams } from 'react-router-dom';
import { Phone, Mail, MapPin, MessageCircle, Send, CheckCircle2, Clock } from 'lucide-react';
import { api } from '../../lib/api';
import { Button } from '../../components/ui/Button';
import { Input } from '../../components/ui/Input';
import { ScrollReveal, ParallaxBox } from '../../components/ui/ScrollEffects';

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
    <div>
      <section className="bg-[#faf6f3] border-b border-[#ece3dd] py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="max-w-3xl space-y-3">
            <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">Contact</p>
            <h1 className="font-display text-3xl sm:text-5xl font-extrabold text-[#181b2e] tracking-[-0.03em] leading-tight">
              Parlons de votre établissement.
            </h1>
            <p className="text-base text-[#4e546d] leading-relaxed">
              Demandez une démonstration guidée, un devis sur mesure en FCFA ou une réponse technique. Notre équipe basée à Cotonou vous répond sous 24 heures ouvrées.
            </p>
          </div>
        </div>
      </section>

      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 grid grid-cols-1 lg:grid-cols-12 gap-12">
        {/* Coordonnées directes */}
        <ScrollReveal direction="left" className="lg:col-span-4 space-y-6">
          <ParallaxBox speed={-0.12}>
            <figure className="group rounded-xl overflow-hidden border border-[#ece3dd] bg-white transition-transform duration-300 hover:-translate-y-1">
              <div className="overflow-hidden">
                <img
                  src="/images/benin-ceg-nokoue.jpg"
                  alt="Entrée du Collège d'Enseignement Général Le Nokoué à Cotonou"
                  className="w-full h-44 object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                  loading="lazy"
                />
              </div>
              <figcaption className="px-3.5 py-2 text-[11px] text-[#5a607a] border-t border-[#ece3dd]">
                CEG Le Nokoué · Cotonou, Bénin
              </figcaption>
            </figure>
          </ParallaxBox>

          <div className="space-y-5 divide-y divide-[#ece3dd]">
            <div className="flex items-start gap-3">
              <Phone className="w-4 h-4 text-[#2329A8] mt-1 flex-shrink-0" />
              <div className="text-sm">
                <p className="font-bold text-[#181b2e]">Téléphone</p>
                <p className="text-[#5a607a] text-xs mt-0.5">+229 01 97 00 00 00</p>
              </div>
            </div>

            <div className="flex items-start gap-3 pt-5">
              <MessageCircle className="w-4 h-4 text-emerald-600 mt-1 flex-shrink-0" />
              <div className="text-sm">
                <p className="font-bold text-[#181b2e]">WhatsApp Direct</p>
                <a
                  href="https://wa.me/2290197000000?text=Bonjour%20Scolaris%2C%20je%20souhaite%20une%20d%C3%A9monstration%20de%20la%20plateforme."
                  target="_blank"
                  rel="noreferrer"
                  className="text-xs font-semibold text-emerald-700 hover:underline mt-0.5 inline-block"
                >
                  Ouvrir une conversation WhatsApp →
                </a>
              </div>
            </div>

            <div className="flex items-start gap-3 pt-5">
              <Mail className="w-4 h-4 text-[#FF6624] mt-1 flex-shrink-0" />
              <div className="text-sm">
                <p className="font-bold text-[#181b2e]">E-mail</p>
                <p className="text-[#5a607a] text-xs mt-0.5">contact@scolaris.bj</p>
              </div>
            </div>

            <div className="flex items-start gap-3 pt-5">
              <MapPin className="w-4 h-4 text-[#2329A8] mt-1 flex-shrink-0" />
              <div className="text-sm">
                <p className="font-bold text-[#181b2e]">Localisation</p>
                <p className="text-[#5a607a] text-xs mt-0.5">Cotonou, Littoral — République du Bénin</p>
              </div>
            </div>

            <div className="flex items-start gap-3 pt-5">
              <Clock className="w-4 h-4 text-[#EE9B29] mt-1 flex-shrink-0" />
              <div className="text-sm">
                <p className="font-bold text-[#181b2e]">Disponibilité</p>
                <p className="text-[#5a607a] text-xs mt-0.5">Lundi au Samedi · 08h00 – 18h00 (WAT)</p>
              </div>
            </div>
          </div>
        </ScrollReveal>

        {/* Formulaire sobre */}
        <ScrollReveal direction="right" delay={100} className="lg:col-span-8">
          <div className="rounded-xl border border-[#ece3dd] bg-white p-6 sm:p-8">
            {confirmation ? (
              <div className="py-10 text-center space-y-4">
                <div className="w-12 h-12 mx-auto rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                  <CheckCircle2 className="w-6 h-6" />
                </div>
                <h2 className="font-display text-xl font-bold text-[#181b2e]">Demande enregistrée</h2>
                <p className="text-sm text-[#5a607a] max-w-md mx-auto">{confirmation.message}</p>
                {confirmation.reference && (
                  <p className="text-xs font-mono font-bold text-[#2329A8] bg-[#faf6f3] border border-[#ece3dd] inline-block px-3 py-1 rounded">
                    Réf. {confirmation.reference}
                  </p>
                )}
                <div className="pt-2">
                  <Button variant="outline" size="sm" onClick={() => setConfirmation(null)}>
                    Envoyer une autre demande
                  </Button>
                </div>
              </div>
            ) : (
              <form onSubmit={handleSubmit} className="space-y-5">
                {errorMsg && (
                  <div className="p-3 rounded-lg bg-[#fff1eb] border border-[#ffd4c2] text-xs font-medium text-[#FF6624]">
                    {errorMsg}
                  </div>
                )}

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <Input
                    label="Nom complet *"
                    required
                    value={nom}
                    onChange={(e) => setNom(e.target.value)}
                    placeholder="Ex. Kossi AGBA"
                  />
                  <Input
                    label="Adresse e-mail *"
                    type="email"
                    required
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    placeholder="direction@college.bj"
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
                    label="Établissement"
                    value={etablissement}
                    onChange={(e) => setEtablissement(e.target.value)}
                    placeholder="Ex. Collège Moderne de Cotonou"
                  />
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label className="block text-xs font-semibold text-[#181b2e] mb-1">
                      Objet *
                    </label>
                    <select
                      value={motif}
                      onChange={(e) => setMotif(e.target.value)}
                      className="w-full px-3 py-2 text-sm bg-white border border-[#d6c8bf] rounded-lg focus:outline-none focus:border-[#2329A8]"
                    >
                      <option value="demo">Demander une démonstration</option>
                      <option value="devis">Demander un devis</option>
                      <option value="support">Support technique</option>
                      <option value="partenariat">Partenariat</option>
                      <option value="autre">Autre</option>
                    </select>
                  </div>
                  <Input
                    label="Formule envisagée (optionnel)"
                    value={formule}
                    onChange={(e) => setFormule(e.target.value)}
                    placeholder="Standard, Professionnel..."
                  />
                </div>

                <div>
                  <label className="block text-xs font-semibold text-[#181b2e] mb-1">
                    Votre besoin *
                  </label>
                  <textarea
                    rows={4}
                    required
                    minLength={10}
                    value={message}
                    onChange={(e) => setMessage(e.target.value)}
                    placeholder="Nombre approximatif d'élèves, de classes et questions prioritaires..."
                    className="w-full px-3 py-2.5 text-sm bg-white border border-[#d6c8bf] rounded-lg focus:outline-none focus:border-[#2329A8]"
                  />
                </div>

                <Button type="submit" variant="primary" size="md" isLoading={isSubmitting}>
                  <Send className="w-4 h-4" />
                  Envoyer la demande
                </Button>
              </form>
            )}
          </div>
        </ScrollReveal>
      </section>
    </div>
  );
};
