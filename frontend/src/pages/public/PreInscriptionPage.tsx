import React, { useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { ScolarisLogo } from '../../components/ui/ScolarisLogo';
import { Input } from '../../components/ui/Input';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import { CheckCircle2, ArrowLeft, Upload } from 'lucide-react';

export const PreInscriptionPage: React.FC = () => {
  const { code } = useParams<{ code: string }>();
  const [submitting, setSubmitting] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [confirmation, setConfirmation] = useState<{ reference: string; etablissement: string } | null>(null);
  const [pieceFile, setPieceFile] = useState<File | null>(null);

  const [form, setForm] = useState({
    niveau_souhaite_id: '',
    nom_eleve: '',
    prenoms_eleve: '',
    sexe: 'M',
    date_naissance: '',
    lieu_naissance: 'Cotonou',
    adresse: '',
    nom_parent: '',
    prenoms_parent: '',
    telephone_parent: '+229 01 ',
    email_parent: '',
  });

  const { data: etab, isLoading, isError } = useQuery({
    queryKey: ['public-etab', code],
    queryFn: async () => (await api.get(`/public/etablissements/${code}`)).data?.data,
    enabled: Boolean(code),
  });

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!code) return;
    setErrorMsg(null);
    setSubmitting(true);
    try {
      const fd = new FormData();
      Object.entries(form).forEach(([k, v]) => {
        if (v) fd.append(k, v);
      });
      if (pieceFile) fd.append('piece_justificative', pieceFile);

      const res = await api.post(`/public/pre-inscriptions/${code}`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      setConfirmation({
        reference: res.data?.data?.reference,
        etablissement: res.data?.data?.etablissement || etab?.nom,
      });
    } catch (err: any) {
      setErrorMsg(err?.message || 'Impossible de soumettre votre demande. Vérifiez les champs.');
    } finally {
      setSubmitting(false);
    }
  };

  if (isLoading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-[#faf6f3] dark:bg-[#0b0e20]">
        <Spinner size="lg" label="Chargement du formulaire de pré-inscription..." />
      </div>
    );
  }

  if (isError || !etab) {
    return (
      <div className="min-h-screen flex flex-col items-center justify-center bg-[#faf6f3] dark:bg-[#0b0e20] p-6 text-center space-y-4">
        <ScolarisLogo size="md" theme="light" />
        <h1 className="font-display text-xl font-bold text-[#181b2e] dark:text-white">
          Établissement introuvable
        </h1>
        <p className="text-sm text-[#5a607a] max-w-md">
          Le lien de pré-inscription demandé ne correspond à aucun établissement actif sur Scolaris.
        </p>
        <Link to="/">
          <Button variant="outline" size="sm">
            <ArrowLeft className="w-4 h-4" />
            Retour à l&apos;accueil
          </Button>
        </Link>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-[#faf6f3] dark:bg-[#0b0e20] py-10 px-4">
      <div className="max-w-2xl mx-auto space-y-6">
        <div className="flex items-center justify-between">
          <Link to="/" className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#5a607a] hover:text-[#2329A8]">
            <ArrowLeft className="w-3.5 h-3.5" />
            Retour au site Scolaris
          </Link>
          <span className="text-xs font-semibold text-[#FF6624] uppercase tracking-wider">Pré-inscription en ligne</span>
        </div>

        <div className="rounded-2xl overflow-hidden bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c]">
          <div className="h-1.5 bg-gradient-to-r from-[#2329A8] via-[#355CF5] to-[#FF6624]" />
          <div className="p-6 sm:p-8">
            <div className="flex items-center gap-4 pb-6 border-b border-[#f2e7e1] dark:border-[#1e254d]">
              {etab.logo_url ? (
                <img src={etab.logo_url} alt={etab.nom} className="w-14 h-14 rounded-xl object-contain border border-[#e5d8d0] p-1 bg-white" />
              ) : (
                <ScolarisLogo size="md" theme="light" />
              )}
              <div>
                <h1 className="font-display text-xl font-extrabold text-[#181b2e] dark:text-white">{etab.nom}</h1>
                <p className="text-xs text-[#5a607a] dark:text-[#9aa3c7]">{etab.adresse || 'Formulaire officiel de pré-inscription'}</p>
              </div>
            </div>

            {confirmation ? (
              <div className="py-8 text-center space-y-4">
                <CheckCircle2 className="w-14 h-14 text-emerald-600 mx-auto" />
                <h2 className="font-display text-xl font-bold text-[#181b2e] dark:text-white">
                  Demande enregistrée avec succès !
                </h2>
                <p className="text-sm text-[#5a607a] dark:text-[#9aa3c7]">
                  Référence de dossier :{' '}
                  <strong className="font-mono text-[#2329A8] dark:text-[#8aa4ff]">{confirmation.reference}</strong>
                </p>
                <p className="text-xs text-[#5a607a] max-w-md mx-auto">
                  La direction de <strong>{confirmation.etablissement}</strong> va examiner votre demande et vous contactera par téléphone.
                </p>
              </div>
            ) : (
              <form onSubmit={handleSubmit} className="space-y-5 pt-6">
                {errorMsg && (
                  <div className="p-3 rounded-xl bg-[#fff1eb] border border-[#FF6624]/40 text-xs text-[#d94e12]">
                    {errorMsg}
                  </div>
                )}

                <h3 className="text-xs font-bold uppercase tracking-wider text-[#2329A8] dark:text-[#8aa4ff]">
                  1. Identité de l&apos;élève
                </h3>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <Input label="Nom de l'élève *" required value={form.nom_eleve} onChange={(e) => setForm({ ...form, nom_eleve: e.target.value })} />
                  <Input label="Prénoms *" required value={form.prenoms_eleve} onChange={(e) => setForm({ ...form, prenoms_eleve: e.target.value })} />
                </div>
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                  <div>
                    <label className="block text-xs font-semibold mb-1">Sexe *</label>
                    <select
                      value={form.sexe}
                      onChange={(e) => setForm({ ...form, sexe: e.target.value })}
                      className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
                    >
                      <option value="M">Masculin</option>
                      <option value="F">Féminin</option>
                    </select>
                  </div>
                  <Input label="Date de naissance *" type="date" required value={form.date_naissance} onChange={(e) => setForm({ ...form, date_naissance: e.target.value })} />
                  <Input label="Lieu de naissance *" required value={form.lieu_naissance} onChange={(e) => setForm({ ...form, lieu_naissance: e.target.value })} />
                </div>

                {Array.isArray(etab.niveaux) && etab.niveaux.length > 0 && (
                  <div>
                    <label className="block text-xs font-semibold mb-1">Niveau / Classe souhaitée</label>
                    <select
                      value={form.niveau_souhaite_id}
                      onChange={(e) => setForm({ ...form, niveau_souhaite_id: e.target.value })}
                      className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
                    >
                      <option value="">Sélectionner un niveau...</option>
                      {etab.niveaux.map((n: any) => (
                        <option key={n.id} value={n.id}>{n.libelle}</option>
                      ))}
                    </select>
                  </div>
                )}

                <h3 className="text-xs font-bold uppercase tracking-wider text-[#2329A8] dark:text-[#8aa4ff] pt-2">
                  2. Parent ou Tuteur légal
                </h3>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <Input label="Nom du parent *" required value={form.nom_parent} onChange={(e) => setForm({ ...form, nom_parent: e.target.value })} />
                  <Input label="Prénoms du parent *" required value={form.prenoms_parent} onChange={(e) => setForm({ ...form, prenoms_parent: e.target.value })} />
                </div>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <Input label="Téléphone (Bénin) *" required value={form.telephone_parent} onChange={(e) => setForm({ ...form, telephone_parent: e.target.value })} />
                  <Input label="E-mail (optionnel)" type="email" value={form.email_parent} onChange={(e) => setForm({ ...form, email_parent: e.target.value })} />
                </div>

                <div>
                  <label className="block text-xs font-semibold mb-1">
                    Pièce justificative (Acte de naissance ou dernier bulletin — PDF/Image, 1 Mo max)
                  </label>
                  <label className="flex items-center gap-2 px-3 py-2.5 rounded-xl border border-dashed border-[#c7d2fe] dark:border-[#252d5c] text-xs cursor-pointer hover:border-[#355CF5]">
                    <Upload className="w-4 h-4 text-[#355CF5]" />
                    <span>{pieceFile ? pieceFile.name : 'Choisir un fichier (optionnel)'}</span>
                    <input
                      type="file"
                      accept=".pdf,image/png,image/jpeg"
                      className="hidden"
                      onChange={(e) => setPieceFile(e.target.files?.[0] || null)}
                    />
                  </label>
                </div>

                <Button type="submit" size="lg" className="w-full" isLoading={submitting}>
                  Soumettre ma demande de pré-inscription
                </Button>
              </form>
            )}
          </div>
        </div>
      </div>
    </div>
  );
};
