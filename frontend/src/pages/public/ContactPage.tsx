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
    <div className="space-y-12 pb-16">
      <section className="bg-gradient-to-r from-[#2329A8] to-[#355CF5] text-white py-16">
        <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-3">
          <span className="inline-block px-3 py-1 rounded-full bg-white/15 text-[#EE9B29] text-xs font-semibold">
            Équipe Scolaris — Bénin
          </span>
          <h1 className="font-display text-3xl sm:text-4xl font-extrabold tracking-tight">
            Contactez-nous ou demandez une démonstration
          </h1>
          <p className="text-sm sm:text-base text-white/85 max-w-2xl mx-auto">
            Une question, un besoin de devis sur mesure ou une présentation complète pour votre collège ou lycée ? Notre équipe vous répond sous 24 heures ouvrées.
          </p>
        </div>
      </section>

      <section className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
        {/* Coordonnées directes */}
        <div className="lg:col-span-5 space-y-4">
          <div className="bg-white rounded-2xl border border-[#e5d8d0] p-6 space-y-5 shadow-xs">
            <h2 className="font-display text-lg font-bold text-[#2329A8]">Nos coordonnées</h2>

            <div className="space-y-4 text-xs">
              <div className="flex items-start gap-3">
                <div className="w-9 h-9 rounded-xl bg-[#eef2ff] text-[#355CF5] flex items-center justify-center flex-shrink-0">
                  <Phone className="w-4 h-4" />
                </div>
                <div>
                  <p className="font-bold text-[#181b2e]">Téléphone</p>
                  <p className="text-[#5a607a] mt-0.5">+229 01 97 00 00 00</p>
                </div>
              </div>

              <div className="flex items-start gap-3">
                <div className="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                  <MessageCircle className="w-4 h-4" />
                </div>
                <div>
                  <p className="font-bold text-[#181b2e]">WhatsApp Direct</p>
                  <a
                    href="https://wa.me/2290197000000?text=Bonjour%20Scolaris%2C%20je%20souhaite%20une%20d%C3%A9monstration%20de%20la%20plateforme."
                    target="_blank"
                    rel="noreferrer"
                    className="inline-flex items-center gap-1 text-emerald-700 font-semibold hover:underline mt-0.5"
                  >
                    Discuter sur WhatsApp (+229 01 97 00 00 00)
                  </a>
                </div>
              </div>

              <div className="flex items-start gap-3">
                <div className="w-9 h-9 rounded-xl bg-[#fff1eb] text-[#FF6624] flex items-center justify-center flex-shrink-0">
                  <Mail className="w-4 h-4" />
                </div>
                <div>
                  <p className="font-bold text-[#181b2e]">Adresse e-mail</p>
                  <p className="text-[#5a607a] mt-0.5">contact@scolaris.bj</p>
                </div>
              </div>

              <div className="flex items-start gap-3">
                <div className="w-9 h-9 rounded-xl bg-[#F2E7E1] text-[#2329A8] flex items-center justify-center flex-shrink-0">
                  <MapPin className="w-4 h-4" />
                </div>
                <div>
                  <p className="font-bold text-[#181b2e]">Localisation</p>
                  <p className="text-[#5a607a] mt-0.5">Cotonou, Département du Littoral — République du Bénin</p>
                </div>
              </div>

              <div className="flex items-start gap-3 pt-2 border-t border-[#F2E7E1]">
                <div className="w-9 h-9 rounded-xl bg-[#faf6f3] text-[#EE9B29] flex items-center justify-center flex-shrink-0">
                  <Clock className="w-4 h-4" />
                </div>
                <div>
                  <p className="font-bold text-[#181b2e]">Horaires d&apos;accompagnement</p>
                  <p className="text-[#5a607a] mt-0.5">Lundi au Samedi · 08h00 – 18h00 (WAT)</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        {/* Formulaire de contact / démo / devis */}
        <div className="lg:col-span-7">
          <div className="bg-white rounded-2xl border border-[#e5d8d0] p-6 sm:p-8 shadow-xs">
            {confirmation ? (
              <div className="py-8 text-center space-y-4">
                <div className="w-14 h-14 mx-auto rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                  <CheckCircle2 className="w-8 h-8" />
                </div>
                <h2 className="font-display text-xl font-bold text-[#2329A8]">Demande envoyée avec succès</h2>
                <p className="text-sm text-[#5a607a] max-w-md mx-auto">{confirmation.message}</p>
                {confirmation.reference && (
                  <p className="text-xs font-mono font-bold text-[#2329A8] bg-[#eef2ff] inline-block px-3 py-1 rounded-lg">
                    Référence : {confirmation.reference}
                  </p>
                )}
                <div className="pt-2">
                  <Button variant="outline" size="sm" onClick={() => setConfirmation(null)}>
                    Envoyer une autre demande
                  </Button>
                </div>
              </div>
            ) : (
              <form onSubmit={handleSubmit} className="space-y-4">
                <h2 className="font-display text-lg font-bold text-[#2329A8]">Envoyer un message</h2>

                {errorMsg && (
                  <div className="p-3 rounded-xl bg-[#fff1eb] border border-[#ffd4c2] text-xs font-medium text-[#FF6624]">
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
                    label="Nom de l'établissement"
                    value={etablissement}
                    onChange={(e) => setEtablissement(e.target.value)}
                    placeholder="Ex. Collège Moderne de Cotonou"
                  />
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label className="block text-xs font-semibold text-[#2329A8] mb-1">
                      Objet de la demande *
                    </label>
                    <select
                      value={motif}
                      onChange={(e) => setMotif(e.target.value)}
                      className="w-full px-3 py-2 text-sm bg-white border border-[#d6c8bf] rounded-lg focus:outline-none focus:border-[#355CF5]"
                    >
                      <option value="demo">Demander une démonstration</option>
                      <option value="devis">Demander un devis</option>
                      <option value="support">Support technique</option>
                      <option value="partenariat">Partenariat institutionnel</option>
                      <option value="autre">Autre demande</option>
                    </select>
                  </div>
                  <Input
                    label="Formule souhaitée (optionnel)"
                    value={formule}
                    onChange={(e) => setFormule(e.target.value)}
                    placeholder="Ex. Professionnel, Standard..."
                  />
                </div>

                <div>
                  <label className="block text-xs font-semibold text-[#2329A8] mb-1">
                    Votre message *
                  </label>
                  <textarea
                    rows={4}
                    required
                    minLength={10}
                    value={message}
                    onChange={(e) => setMessage(e.target.value)}
                    placeholder="Indiquez le nombre approximatif d'élèves, de classes et vos attentes prioritaires..."
                    className="w-full px-3 py-2.5 text-sm bg-white border border-[#d6c8bf] rounded-xl focus:outline-none focus:border-[#355CF5]"
                  />
                </div>

                <Button type="submit" variant="primary" size="md" isLoading={isSubmitting} className="w-full sm:w-auto">
                  <Send className="w-4 h-4" />
                  Envoyer ma demande
                </Button>
              </form>
            )}
          </div>
        </div>
      </section>
    </div>
  );
};
