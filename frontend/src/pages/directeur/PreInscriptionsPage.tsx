import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { useAuth } from '../../context/AuthContext';
import { directeurService } from '../../services/directeurService';
import { HeroBanner } from '../../components/dashboard/DashboardWidgets';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import { CheckCircle2, XCircle, Copy, ExternalLink, FileText } from 'lucide-react';

export const PreInscriptionsPage: React.FC = () => {
  const { etablissement } = useAuth();
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const [selectedClasses, setSelectedClasses] = useState<Record<number, string>>({});
  const [processingId, setProcessingId] = useState<number | null>(null);

  const { data: demandes = [], isLoading } = useQuery<any[]>({
    queryKey: ['pre-inscriptions'],
    queryFn: async () => (await api.get('/pre-inscriptions')).data?.data || [],
  });

  const { data: classes = [] } = useQuery<any[]>({
    queryKey: ['pre-classes'],
    queryFn: () => directeurService.getClasses(),
  });

  const publicUrl = etablissement?.code
    ? `${window.location.origin}/pre-inscription/${etablissement.code}`
    : null;

  const handleCopyLink = () => {
    if (!publicUrl) return;
    navigator.clipboard?.writeText(publicUrl);
    success('Lien de pré-inscription en ligne copié !');
  };

  const handleValider = async (id: number) => {
    setProcessingId(id);
    try {
      const classeId = selectedClasses[id] ? Number(selectedClasses[id]) : undefined;
      const res = await api.post(`/pre-inscriptions/${id}/valider`, classeId ? { classe_id: classeId } : {});
      success(res.data?.message || 'Demande validée et élève inscrit !');
      queryClient.invalidateQueries({ queryKey: ['pre-inscriptions'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la validation.');
    } finally {
      setProcessingId(null);
    }
  };

  const handleRefuser = async (id: number) => {
    const motif = window.prompt('Motif du refus (optionnel) :', 'Dossier incomplet');
    if (motif === null) return;
    setProcessingId(id);
    try {
      await api.post(`/pre-inscriptions/${id}/refuser`, { motif_refus: motif });
      success('Demande refusée.');
      queryClient.invalidateQueries({ queryKey: ['pre-inscriptions'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors du refus.');
    } finally {
      setProcessingId(null);
    }
  };

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Admissions en ligne"
        title="Pré-inscriptions en ligne"
        subtitle="Partagez le lien public aux parents et validez les dossiers en 1 clic (création élève, matricule, parent et inscription)."
        actions={
          publicUrl ? (
            <>
              <Button variant="outline" size="sm" onClick={handleCopyLink}>
                <Copy className="w-3.5 h-3.5" />
                Copier le lien public
              </Button>
              <a href={publicUrl} target="_blank" rel="noopener noreferrer">
                <Button size="sm" className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none">
                  <ExternalLink className="w-3.5 h-3.5" />
                  Ouvrir le formulaire
                </Button>
              </a>
            </>
          ) : undefined
        }
        meta={publicUrl ? `Lien public : ${publicUrl}` : undefined}
      />

      {isLoading ? (
        <div className="py-16 flex justify-center"><Spinner size="lg" /></div>
      ) : demandes.length === 0 ? (
        <EmptyState
          title="Aucune pré-inscription reçue"
          description="Partagez votre lien de pré-inscription en ligne aux familles pour recevoir leurs demandes ici."
        />
      ) : (
        <Card title={`Dossiers reçus (${demandes.length})`}>
          <div className="divide-y divide-[#f2e7e1] dark:divide-[#1e254d]">
            {demandes.map((d) => (
              <div key={d.id} className="py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 text-xs">
                <div className="space-y-1">
                  <div className="flex items-center gap-2 flex-wrap">
                    <span className="font-mono font-bold text-[#2329A8] dark:text-[#8aa4ff]">{d.reference}</span>
                    <Badge
                      variant={d.statut === 'validee' ? 'success' : d.statut === 'refusee' ? 'danger' : 'warning'}
                      size="sm"
                    >
                      {d.statut}
                    </Badge>
                    {d.niveau_souhaite && <Badge variant="info" size="sm">{d.niveau_souhaite}</Badge>}
                    {d.piece_justificative_nom && (
                      <span className="inline-flex items-center gap-1 text-[11px] text-[#355CF5]">
                        <FileText className="w-3 h-3" />
                        {d.piece_justificative_nom}
                      </span>
                    )}
                  </div>
                  <p className="text-sm font-bold text-[#181b2e] dark:text-white">
                    {d.nom_eleve} {d.prenoms_eleve} ({d.sexe}) — Né(e) le {d.date_naissance} à {d.lieu_naissance}
                  </p>
                  <p className="text-[#5a607a] dark:text-[#9aa3c7]">
                    Parent : <strong>{d.nom_parent} {d.prenoms_parent}</strong> · Tél : {d.telephone_parent}
                    {d.email_parent ? ` · ${d.email_parent}` : ''}
                  </p>
                </div>

                {d.statut === 'en_attente' && (
                  <div className="flex flex-wrap items-center gap-2 shrink-0">
                    <select
                      aria-label="Classe d'affectation"
                      value={selectedClasses[d.id] || ''}
                      onChange={(e) => setSelectedClasses((prev) => ({ ...prev, [d.id]: e.target.value }))}
                      className="h-9 px-2.5 rounded-lg text-xs border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
                    >
                      <option value="">Classe (optionnel)...</option>
                      {classes.map((c: any) => <option key={c.id} value={c.id}>{c.libelle}</option>)}
                    </select>
                    <Button
                      size="sm"
                      isLoading={processingId === d.id}
                      onClick={() => handleValider(d.id)}
                    >
                      <CheckCircle2 className="w-3.5 h-3.5" />
                      Valider &amp; Inscrire
                    </Button>
                    <Button
                      size="sm"
                      variant="outline"
                      disabled={processingId === d.id}
                      onClick={() => handleRefuser(d.id)}
                    >
                      <XCircle className="w-3.5 h-3.5 text-[#FF6624]" />
                      Refuser
                    </Button>
                  </div>
                )}
              </div>
            ))}
          </div>
        </Card>
      )}
    </div>
  );
};
