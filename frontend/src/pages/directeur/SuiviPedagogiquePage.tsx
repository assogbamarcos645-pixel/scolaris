import React, { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { directeurService } from '../../services/directeurService';
import { HeroBanner } from '../../components/dashboard/DashboardWidgets';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import {
  AlertTriangle,
  TrendingUp,
  Compass,
  FileDown,
} from 'lucide-react';
import {
  ResponsiveContainer,
  LineChart,
  Line,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
} from 'recharts';

export const SuiviPedagogiquePage: React.FC = () => {
  const { error: toastError } = useToast();
  const [tab, setTab] = useState<'decrochage' | 'progression'>('decrochage');
  const [selectedEleveId, setSelectedEleveId] = useState<string>('');
  const [downloadingPdf, setDownloadingPdf] = useState(false);

  const { data: alertesData, isLoading: loadingAlertes } = useQuery({
    queryKey: ['alertes-decrochage'],
    queryFn: async () => (await api.get('/pedagogie/alertes-decrochage')).data,
  });

  const { data: elevesData } = useQuery({
    queryKey: ['suivi-eleves-list'],
    queryFn: () => directeurService.getEleves({ per_page: 200 }),
  });

  const eleves: any[] = elevesData?.data || (Array.isArray(elevesData) ? elevesData : []);
  const alertes: any[] = alertesData?.data || [];
  const resume = alertesData?.resume || { total: 0, critique: 0, modere: 0 };

  const { data: progressionData, isLoading: loadingProg } = useQuery({
    queryKey: ['eleve-progression', selectedEleveId],
    queryFn: async () => (await api.get(`/eleves/${selectedEleveId}/progression`)).data,
    enabled: Boolean(selectedEleveId),
  });

  const { data: orientationData } = useQuery({
    queryKey: ['eleve-orientation', selectedEleveId],
    queryFn: async () => (await api.get(`/eleves/${selectedEleveId}/orientation`)).data,
    enabled: Boolean(selectedEleveId),
  });

  const handleDownloadLivret = async (eleveId: number | string) => {
    setDownloadingPdf(true);
    try {
      const res = await api.get(`/eleves/${eleveId}/livret-scolaire/pdf`, { responseType: 'blob' });
      const blob = new Blob([res.data], { type: 'application/pdf' });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `livret-scolaire-eleve-${eleveId}.pdf`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      window.URL.revokeObjectURL(url);
    } catch (err: any) {
      toastError(err?.message || 'Impossible de télécharger le livret scolaire.');
    } finally {
      setDownloadingPdf(false);
    }
  };

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Pédagogie Avancée & Réussite"
        title="Alertes décrochage, Progression, Orientation & Livret"
        subtitle="Détection automatique des élèves à suivre, courbes d'évolution des moyennes, suggestions de filières et livret scolaire cumulé multi-années."
        footer={
          <div className="flex items-center gap-1.5 flex-wrap">
            <button
              type="button"
              onClick={() => setTab('decrochage')}
              className={`inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                tab === 'decrochage'
                  ? 'bg-[#2329A8] text-white'
                  : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'
              }`}
            >
              <AlertTriangle className="w-3.5 h-3.5" />
              Alertes décrochage ({resume.total})
            </button>
            <button
              type="button"
              onClick={() => setTab('progression')}
              className={`inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                tab === 'progression'
                  ? 'bg-[#2329A8] text-white'
                  : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'
              }`}
            >
              <TrendingUp className="w-3.5 h-3.5" />
              Progression, Orientation &amp; Livret PDF
            </button>
          </div>
        }
      />

      {tab === 'decrochage' ? (
        loadingAlertes ? (
          <div className="py-16 flex justify-center"><Spinner size="lg" /></div>
        ) : (
          <>
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <Card>
                <p className="text-[11px] uppercase font-semibold text-[#5a607a] dark:text-[#9aa3c7]">Élèves à suivre</p>
                <p className="font-display text-2xl font-bold text-[#181b2e] dark:text-white mt-1">{resume.total}</p>
              </Card>
              <Card>
                <p className="text-[11px] uppercase font-semibold text-[#5a607a] dark:text-[#9aa3c7]">Risque critique</p>
                <p className="font-display text-2xl font-bold text-[#FF6624] mt-1">{resume.critique}</p>
              </Card>
              <Card>
                <p className="text-[11px] uppercase font-semibold text-[#5a607a] dark:text-[#9aa3c7]">Risque modéré</p>
                <p className="font-display text-2xl font-bold text-[#EE9B29] mt-1">{resume.modere}</p>
              </Card>
            </div>

            {alertes.length === 0 ? (
              <EmptyState
                title="Aucune alerte de décrochage détectée"
                description="Aucun élève ne présente de baisse significative de moyenne ou d'absences répétées sur les 30 derniers jours."
              />
            ) : (
              <div className="space-y-3">
                {alertes.map((a) => (
                  <Card key={a.eleve_id}>
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                      <div className="space-y-1">
                        <div className="flex items-center gap-2 flex-wrap">
                          <Badge variant={a.niveau_risque === 'critique' ? 'danger' : 'warning'} size="sm">
                            {a.niveau_risque === 'critique' ? 'Critique' : 'À surveiller'}
                          </Badge>
                          <span className="text-sm font-bold text-[#181b2e] dark:text-white">
                            {a.nom_complet} ({a.matricule})
                          </span>
                          <Badge variant="neutral" size="sm">{a.classe_libelle}</Badge>
                        </div>
                        <ul className="text-xs text-[#4e546d] dark:text-[#c7d0f0] list-disc pl-5">
                          {a.raisons.map((r: string, i: number) => <li key={i}>{r}</li>)}
                        </ul>
                      </div>

                      <div className="flex items-center gap-2 shrink-0">
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => {
                            setSelectedEleveId(String(a.eleve_id));
                            setTab('progression');
                          }}
                        >
                          <Compass className="w-3.5 h-3.5" />
                          Analyser
                        </Button>
                        <Button
                          size="sm"
                          isLoading={downloadingPdf}
                          onClick={() => handleDownloadLivret(a.eleve_id)}
                        >
                          <FileDown className="w-3.5 h-3.5" />
                          Livret PDF
                        </Button>
                      </div>
                    </div>
                  </Card>
                ))}
              </div>
            )}
          </>
        )
      ) : (
        <div className="space-y-4">
          <Card>
            <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
              <div className="flex-1">
                <label className="block text-xs font-semibold text-[#4e546d] dark:text-[#c7d0f0] mb-1">
                  Sélectionner un élève
                </label>
                <select
                  value={selectedEleveId}
                  onChange={(e) => setSelectedEleveId(e.target.value)}
                  className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b] text-[#181b2e] dark:text-[#eef1fb]"
                >
                  <option value="">Choisir un élève...</option>
                  {eleves.map((el) => (
                    <option key={el.id} value={el.id}>
                      {el.nom} {el.prenoms} ({el.matricule})
                    </option>
                  ))}
                </select>
              </div>
              {selectedEleveId && (
                <Button
                  size="sm"
                  isLoading={downloadingPdf}
                  onClick={() => handleDownloadLivret(selectedEleveId)}
                  className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
                >
                  <FileDown className="w-4 h-4" />
                  Télécharger Livret Scolaire &amp; Transfert (PDF)
                </Button>
              )}
            </div>
          </Card>

          {selectedEleveId && (
            loadingProg ? (
              <div className="py-12 flex justify-center"><Spinner size="lg" /></div>
            ) : (
              <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <Card
                  title="Courbe d'évolution des moyennes"
                  subtitle={
                    progressionData?.tendance !== null && progressionData?.tendance !== undefined
                      ? `Évolution récente : ${progressionData.tendance >= 0 ? '+' : ''}${progressionData.tendance} pts`
                      : 'Évolution période par période'
                  }
                >
                  {(progressionData?.points || []).length === 0 ? (
                    <p className="text-xs text-[#848aa3] py-6 text-center">Aucun bulletin généré pour cet élève.</p>
                  ) : (
                    <div className="h-64 w-full">
                      <ResponsiveContainer width="100%" height="100%">
                        <LineChart data={progressionData.points}>
                          <CartesianGrid strokeDasharray="3 3" opacity={0.25} />
                          <XAxis dataKey="periode" tick={{ fontSize: 11 }} />
                          <YAxis domain={[0, 20]} tick={{ fontSize: 11 }} />
                          <Tooltip />
                          <Line type="monotone" dataKey="moyenne" stroke="#2329A8" strokeWidth={2.5} dot={{ r: 4 }} />
                        </LineChart>
                      </ResponsiveContainer>
                    </div>
                  )}
                </Card>

                <Card title="Orientation & Avis de passage" subtitle="Suggestions automatiques selon les pôles disciplinaires">
                  {orientationData ? (
                    <div className="space-y-3">
                      <div className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147]">
                        <p className="text-[11px] font-semibold uppercase text-[#5a607a] dark:text-[#9aa3c7]">Avis de passage</p>
                        <p className="text-sm font-bold text-[#2329A8] dark:text-[#8aa4ff] mt-0.5">
                          {orientationData.avis_passage}
                        </p>
                      </div>

                      <div className="grid grid-cols-3 gap-2 text-center">
                        <div className="p-2.5 rounded-lg bg-[#faf6f3] dark:bg-[#1a2147]">
                          <div className="text-[10px] text-[#848aa3]">Sciences</div>
                          <div className="text-sm font-bold text-[#181b2e] dark:text-white">
                            {orientationData.poles?.sciences ?? '—'}
                          </div>
                        </div>
                        <div className="p-2.5 rounded-lg bg-[#faf6f3] dark:bg-[#1a2147]">
                          <div className="text-[10px] text-[#848aa3]">Lettres</div>
                          <div className="text-sm font-bold text-[#181b2e] dark:text-white">
                            {orientationData.poles?.lettres ?? '—'}
                          </div>
                        </div>
                        <div className="p-2.5 rounded-lg bg-[#faf6f3] dark:bg-[#1a2147]">
                          <div className="text-[10px] text-[#848aa3]">Économie</div>
                          <div className="text-sm font-bold text-[#181b2e] dark:text-white">
                            {orientationData.poles?.economie ?? '—'}
                          </div>
                        </div>
                      </div>

                      <div className="space-y-2">
                        {(orientationData.filieres_suggerees || []).map((f: any, idx: number) => (
                          <div key={idx} className="p-2.5 rounded-lg border border-[#e5d8d0] dark:border-[#252d5c]">
                            <div className="text-xs font-bold text-[#181b2e] dark:text-white">{f.serie}</div>
                            <div className="text-[11px] text-[#5a607a] dark:text-[#9aa3c7]">{f.justification}</div>
                          </div>
                        ))}
                      </div>
                    </div>
                  ) : null}
                </Card>
              </div>
            )
          )}
        </div>
      )}
    </div>
  );
};
