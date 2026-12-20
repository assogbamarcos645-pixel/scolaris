import React, { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { enseignantService } from '../../services/enseignantService';
import { HeroBanner } from '../../components/dashboard/DashboardWidgets';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import { Award, Download, Users, TrendingUp } from 'lucide-react';

export const ExamensInspectionPage: React.FC = () => {
  const { error: toastError } = useToast();
  const [selectedSessionId, setSelectedSessionId] = useState<string>('');
  const [downloading, setDownloading] = useState(false);

  const { data: sessions = [] } = useQuery<any[]>({
    queryKey: ['inspection-sessions-examens-blancs'],
    queryFn: () => enseignantService.getSessionsExamensBlancs(),
  });

  const { data, isLoading } = useQuery({
    queryKey: ['examens-statistiques-officielles', selectedSessionId],
    queryFn: async () => {
      const res = await api.get('/examens/statistiques-officielles', {
        params: selectedSessionId ? { session_id: Number(selectedSessionId) } : {},
      });
      return res.data;
    },
  });

  const handleDownloadPdf = async () => {
    setDownloading(true);
    try {
      const res = await api.get('/examens/rapport-inspection/pdf', {
        params: selectedSessionId ? { session_id: Number(selectedSessionId) } : {},
        responseType: 'blob',
      });
      const blob = new Blob([res.data], { type: 'application/pdf' });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `rapport-inspection-ddestfp-${new Date().toISOString().slice(0, 10)}.pdf`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      window.URL.revokeObjectURL(url);
    } catch (err: any) {
      toastError(err?.message || 'Impossible de générer le rapport PDF pour l\'inspection.');
    } finally {
      setDownloading(false);
    }
  };

  const synthese = data?.synthese_etablissement;
  const bepc = data?.bepc;
  const bac = data?.bac;
  const classes: any[] = data?.classes || [];

  const renderExamCard = (exam: any) => {
    if (!exam) return null;
    return (
      <Card
        title={exam.titre}
        subtitle={
          exam.classes?.length
            ? `Classes concernées : ${exam.classes.join(', ')}`
            : 'Aucune classe identifiée pour cet examen sur l\'année active'
        }
      >
        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
          <div className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147]">
            <p className="text-[10px] uppercase font-semibold text-[#5a607a] dark:text-[#9aa3c7]">Effectif / Évalués</p>
            <p className="font-display text-lg font-bold text-[#181b2e] dark:text-white">
              {exam.effectif} <span className="text-xs font-normal text-[#848aa3]">({exam.evalues})</span>
            </p>
          </div>
          <div className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147]">
            <p className="text-[10px] uppercase font-semibold text-[#5a607a] dark:text-[#9aa3c7]">Taux réussite</p>
            <p className="font-display text-lg font-bold text-[#2329A8] dark:text-[#8aa4ff]">
              {exam.taux_reussite !== null ? `${exam.taux_reussite} %` : '—'}
            </p>
          </div>
          <div className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147]">
            <p className="text-[10px] uppercase font-semibold text-[#5a607a] dark:text-[#9aa3c7]">Garçons / Filles</p>
            <p className="font-display text-sm font-bold text-[#181b2e] dark:text-white mt-1">
              {exam.taux_garcons !== null ? `${exam.taux_garcons}%` : '—'} / {exam.taux_filles !== null ? `${exam.taux_filles}%` : '—'}
            </p>
          </div>
          <div className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147]">
            <p className="text-[10px] uppercase font-semibold text-[#5a607a] dark:text-[#9aa3c7]">Moyenne</p>
            <p className="font-display text-lg font-bold text-[#181b2e] dark:text-white">
              {exam.moyenne_generale !== null ? `${exam.moyenne_generale}/20` : '—'}
            </p>
          </div>
        </div>

        <div className="flex flex-wrap items-center gap-2 text-xs">
          <Badge variant="success" size="sm">Très Bien : {exam.mentions?.tres_bien ?? 0}</Badge>
          <Badge variant="info" size="sm">Bien : {exam.mentions?.bien ?? 0}</Badge>
          <Badge variant="neutral" size="sm">Assez Bien : {exam.mentions?.assez_bien ?? 0}</Badge>
          <Badge variant="warning" size="sm">Passable : {exam.mentions?.passable ?? 0}</Badge>
          <Badge variant="danger" size="sm">Insuffisant : {exam.mentions?.insuffisant ?? 0}</Badge>
        </div>
      </Card>
    );
  };

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Examens Officiels & Inspection (MESTFP / DDESTFP)"
        title="Statistiques BEPC / BAC & Rapport Inspection"
        subtitle="Suivi des taux de réussite par examen, par classe et par sexe, avec génération du rapport officiel PDF pour l'inspection."
        actions={
          <Button
            size="sm"
            isLoading={downloading}
            onClick={handleDownloadPdf}
            className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
          >
            <Download className="w-4 h-4" />
            Télécharger Rapport Inspection (PDF)
          </Button>
        }
        footer={
          <div className="flex flex-wrap items-center justify-between gap-3">
            <span className="text-xs font-semibold text-[#4e546d] dark:text-[#c7d0f0]">
              Année scolaire : {data?.annee_scolaire || 'En cours'}
            </span>
            {sessions.length > 0 && (
              <select
                aria-label="Session d'examen blanc"
                value={selectedSessionId}
                onChange={(e) => setSelectedSessionId(e.target.value)}
                className="h-8 px-2.5 rounded-lg text-xs border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b] text-[#181b2e] dark:text-[#eef1fb]"
              >
                <option value="">Dernière session / Bulletins</option>
                {sessions.map((s: any) => (
                  <option key={s.id} value={s.id}>{s.nom}</option>
                ))}
              </select>
            )}
          </div>
        }
      />

      {isLoading ? (
        <div className="py-16 flex justify-center">
          <Spinner size="lg" label="Calcul des statistiques d'examens..." />
        </div>
      ) : (
        <>
          {synthese && (
            <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
              <Card>
                <div className="flex items-center justify-between">
                  <div>
                    <p className="text-[11px] font-semibold uppercase text-[#5a607a] dark:text-[#9aa3c7]">Effectif total</p>
                    <p className="font-display text-2xl font-bold text-[#181b2e] dark:text-white mt-1">{synthese.total_eleves}</p>
                  </div>
                  <Users className="w-7 h-7 text-[#2329A8] dark:text-[#8aa4ff]" />
                </div>
              </Card>
              <Card>
                <div className="flex items-center justify-between">
                  <div>
                    <p className="text-[11px] font-semibold uppercase text-[#5a607a] dark:text-[#9aa3c7]">Garçons / Filles</p>
                    <p className="font-display text-xl font-bold text-[#181b2e] dark:text-white mt-1">
                      {synthese.total_garcons} / {synthese.total_filles}
                    </p>
                  </div>
                  <TrendingUp className="w-7 h-7 text-emerald-600" />
                </div>
              </Card>
              <Card>
                <div className="flex items-center justify-between">
                  <div>
                    <p className="text-[11px] font-semibold uppercase text-[#5a607a] dark:text-[#9aa3c7]">Part des filles</p>
                    <p className="font-display text-2xl font-bold text-[#181b2e] dark:text-white mt-1">{synthese.ratio_filles_pct} %</p>
                  </div>
                  <Award className="w-7 h-7 text-[#FF6624]" />
                </div>
              </Card>
              <Card>
                <div className="flex items-center justify-between">
                  <div>
                    <p className="text-[11px] font-semibold uppercase text-[#5a607a] dark:text-[#9aa3c7]">Classes actives</p>
                    <p className="font-display text-2xl font-bold text-[#181b2e] dark:text-white mt-1">{synthese.nb_classes}</p>
                  </div>
                  <Award className="w-7 h-7 text-[#EE9B29]" />
                </div>
              </Card>
            </div>
          )}

          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
            {renderExamCard(bepc)}
            {renderExamCard(bac)}
          </div>

          <Card title="Détail statistique par classe" subtitle="Répartition Garçons/Filles, admis et moyennes">
            {classes.length === 0 ? (
              <EmptyState title="Aucune classe" description="Aucune classe active trouvée pour cette année scolaire." />
            ) : (
              <div className="overflow-x-auto -mx-4 sm:-mx-6 px-4 sm:px-6">
                <table className="w-full text-left border-collapse min-w-[760px] text-xs">
                  <thead>
                    <tr className="border-b border-[#e5d8d0] dark:border-[#252d5c] text-[11px] font-bold uppercase tracking-wider text-[#5a607a] dark:text-[#9aa3c7]">
                      <th className="py-2.5 px-3">Classe</th>
                      <th className="py-2.5 px-3">Examen</th>
                      <th className="py-2.5 px-3 text-right">Effectif</th>
                      <th className="py-2.5 px-3 text-right">G / F</th>
                      <th className="py-2.5 px-3 text-right">Évalués</th>
                      <th className="py-2.5 px-3 text-right">Admis</th>
                      <th className="py-2.5 px-3 text-right">Taux</th>
                      <th className="py-2.5 px-3 text-right">Moyenne</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-[#e5d8d0]/70 dark:divide-[#252d5c]/70">
                    {classes.map((c) => (
                      <tr key={c.classe_id} className="hover:bg-[#faf6f3]/60 dark:hover:bg-[#1a2147]/40">
                        <td className="py-2.5 px-3 font-bold text-[#181b2e] dark:text-white">{c.classe_libelle}</td>
                        <td className="py-2.5 px-3">
                          {c.examen ? <Badge variant="info" size="sm">{c.examen}</Badge> : '—'}
                        </td>
                        <td className="py-2.5 px-3 text-right">{c.effectif}</td>
                        <td className="py-2.5 px-3 text-right">{c.garcons} / {c.filles}</td>
                        <td className="py-2.5 px-3 text-right">{c.evalues}</td>
                        <td className="py-2.5 px-3 text-right font-semibold">{c.admis}</td>
                        <td className="py-2.5 px-3 text-right font-bold text-[#2329A8] dark:text-[#8aa4ff]">
                          {c.taux_reussite !== null ? `${c.taux_reussite} %` : '—'}
                        </td>
                        <td className="py-2.5 px-3 text-right">
                          {c.moyenne_classe !== null ? `${c.moyenne_classe}/20` : '—'}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </Card>
        </>
      )}
    </div>
  );
};
