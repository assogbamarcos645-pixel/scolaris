import React, { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { directeurService } from '../../services/directeurService';
import { api } from '../../lib/api';
import { downloadBlob } from '../../utils/download';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { useToast } from '../../components/ui/Toast';
import { Download, Send, Play } from 'lucide-react';

export const BulletinsPage: React.FC = () => {
  const [selectedClasseId, setSelectedClasseId] = useState<number | ''>('');
  const [periodeId, setPeriodeId] = useState<number | ''>('');
  const [isProcessing, setIsProcessing] = useState(false);

  const { success, error: toastError } = useToast();

  const { data: classesData } = useQuery({
    queryKey: ['classes'],
    queryFn: () => directeurService.getClasses(),
  });

  const { data: periodesData } = useQuery({
    queryKey: ['periodes-annee-courante'],
    queryFn: () => directeurService.getPeriodesAnneeCourante(),
  });

  const classes = classesData || [];
  const periodes = periodesData || [];
  const activePeriodeId = periodeId || (periodes[0]?.id ?? '');
  const canAct = Boolean(selectedClasseId && activePeriodeId && !isProcessing);

  const handleGenererBulletins = async () => {
    if (!selectedClasseId || !activePeriodeId) {
      toastError('Veuillez sélectionner une période et une classe.');
      return;
    }
    setIsProcessing(true);
    try {
      await directeurService.genererBulletinsClasse(Number(selectedClasseId), Number(activePeriodeId));
      success('Génération des bulletins terminée avec succès.');
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la génération des bulletins.');
    } finally {
      setIsProcessing(false);
    }
  };

  const handlePublierBulletins = async () => {
    if (!selectedClasseId || !activePeriodeId) {
      toastError('Veuillez sélectionner une période et une classe.');
      return;
    }
    if (!window.confirm('Confirmer la publication des bulletins ? Les parents recevront les notifications.')) {
      return;
    }
    setIsProcessing(true);
    try {
      await directeurService.publierBulletinsClasse(Number(selectedClasseId), Number(activePeriodeId));
      success('Bulletins publiés avec succès et notifications transmises aux parents.');
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la publication.');
    } finally {
      setIsProcessing(false);
    }
  };

  const handleTelechargerPdfClasse = async () => {
    if (!selectedClasseId || !activePeriodeId) {
      toastError('Veuillez sélectionner une période et une classe.');
      return;
    }
    setIsProcessing(true);
    try {
      const response = await api.get(`/classes/${selectedClasseId}/bulletins/pdf`, {
        params: { periode_id: activePeriodeId },
        responseType: 'blob',
      });
      downloadBlob(response, `bulletins-classe-${selectedClasseId}.pdf`);
      success('Téléchargement du PDF des bulletins démarré.');
    } catch (err: any) {
      toastError(err.message || 'Aucun bulletin généré pour cette classe sur cette période.');
    } finally {
      setIsProcessing(false);
    }
  };

  return (
    <div className="space-y-6">
      <div>
        <h2 className="font-display text-xl font-bold text-[#2329A8] tracking-tight">
          Gestion des Bulletins Scolaires
        </h2>
        <p className="text-xs text-[#5a607a] mt-1">
          Calcul des moyennes semestrielles/trimestrielles, snapshots figés, publication et impression PDF groupée.
        </p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
        <Card title="Étape 1 : Période & Classe">
          <div className="space-y-3">
            <div>
              <label className="block text-xs font-semibold text-[#2329A8] mb-1">
                Période d&apos;évaluation
              </label>
              <select
                value={activePeriodeId}
                onChange={(e) => setPeriodeId(Number(e.target.value) || '')}
                className="w-full px-3 py-2 text-sm bg-white border border-[#d6c8bf] rounded-lg focus:outline-none focus:border-[#355CF5]"
              >
                {periodes.length === 0 && <option value="">Aucune période disponible</option>}
                {periodes.map((p: any) => (
                  <option key={p.id} value={p.id}>
                    {p.libelle}
                  </option>
                ))}
              </select>
            </div>

            <div>
              <label className="block text-xs font-semibold text-[#2329A8] mb-1">Classe ciblée</label>
              <select
                value={selectedClasseId}
                onChange={(e) => setSelectedClasseId(Number(e.target.value) || '')}
                className="w-full px-3 py-2 text-sm bg-white border border-[#d6c8bf] rounded-lg focus:outline-none focus:border-[#355CF5]"
              >
                <option value="">Sélectionner une classe...</option>
                {classes.map((c: any) => (
                  <option key={c.id} value={c.id}>
                    {c.libelle}
                  </option>
                ))}
              </select>
            </div>
          </div>
        </Card>

        <Card title="Étape 2 : Génération & PDF">
          <div className="space-y-3">
            <p className="text-xs text-[#5a607a]">
              Calcule les moyennes pondérées (coefficients officiels MESTFP 2024), rangs et mentions pour tous les élèves de la classe.
            </p>
            <Button
              variant="outline"
              size="sm"
              className="w-full"
              disabled={!canAct}
              isLoading={isProcessing}
              onClick={handleGenererBulletins}
            >
              <Play className="w-3.5 h-3.5" />
              Calculer &amp; Générer les Bulletins
            </Button>
            <Button
              variant="outline"
              size="sm"
              className="w-full"
              disabled={!canAct}
              isLoading={isProcessing}
              onClick={handleTelechargerPdfClasse}
            >
              <Download className="w-3.5 h-3.5" />
              Télécharger les Bulletins (PDF)
            </Button>
          </div>
        </Card>

        <Card title="Étape 3 : Publication">
          <div className="space-y-3">
            <p className="text-xs text-[#5a607a]">
              Fige définitivement les données (snapshot anti-altération), rend les bulletins téléchargeables par les parents et notifie automatiquement.
            </p>
            <Button
              variant="primary"
              size="sm"
              className="w-full"
              disabled={!canAct}
              isLoading={isProcessing}
              onClick={handlePublierBulletins}
            >
              <Send className="w-3.5 h-3.5" />
              Publier les Bulletins
            </Button>
          </div>
        </Card>
      </div>

      <Card title="Consignes & Règles Officielles">
        <ul className="text-xs text-[#5a607a] space-y-2 list-disc list-inside">
          <li>
            Seules les évaluations de statut <strong className="text-[#181b2e]">publiée</strong> et de types interrogation / devoir sont comptabilisées.
          </li>
          <li>
            Les épreuves d&apos;examens blancs demeurent isolées et ne sont jamais intégrées dans les bulletins officiels.
          </li>
          <li>
            Un bulletin publié génère un snapshot JSON scellé et un code QR vérifiable garantissant l&apos;intégrité des notes imprimées.
          </li>
        </ul>
      </Card>
    </div>
  );
};
