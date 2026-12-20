import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { Card } from '../ui/Card';
import { Button } from '../ui/Button';
import { useToast } from '../ui/Toast';
import { Database, Download, HardDrive } from 'lucide-react';

export const SauvegardesExportCard: React.FC = () => {
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();
  const [busyExport, setBusyExport] = useState(false);
  const [busyBackup, setBusyBackup] = useState(false);

  const { data: historique = [] } = useQuery<any[]>({
    queryKey: ['sauvegardes-historique'],
    queryFn: async () => (await api.get('/exports/historique')).data?.data || [],
  });

  const handleExportComplet = async () => {
    setBusyExport(true);
    try {
      const res = await api.get('/exports/complet', { responseType: 'blob' });
      const blob = new Blob([res.data], { type: 'application/json' });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `scolaris-export-complet-${new Date().toISOString().slice(0, 10)}.json`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      window.URL.revokeObjectURL(url);
      success('Export complet téléchargé.');
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de l\'export complet.');
    } finally {
      setBusyExport(false);
    }
  };

  const handleBackupNow = async () => {
    setBusyBackup(true);
    try {
      const res = await api.post('/exports/sauvegarde-maintenant');
      success(res.data?.message || 'Sauvegarde créée.');
      queryClient.invalidateQueries({ queryKey: ['sauvegardes-historique'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la sauvegarde.');
    } finally {
      setBusyBackup(false);
    }
  };

  return (
    <Card
      title="Sauvegardes automatiques & Export complet"
      subtitle="Une sauvegarde automatique est planifiée chaque nuit à 02h00. Vous pouvez aussi archiver ou exporter l'ensemble des données de votre établissement à tout moment."
    >
      <div className="space-y-4">
        <div className="flex flex-wrap items-center gap-2.5">
          <Button
            size="sm"
            isLoading={busyExport}
            onClick={handleExportComplet}
            className="bg-[#2329A8] hover:bg-[#1b2085] text-white border-none"
          >
            <Download className="w-4 h-4" />
            Exporter toutes les données (JSON)
          </Button>
          <Button
            size="sm"
            variant="outline"
            isLoading={busyBackup}
            onClick={handleBackupNow}
          >
            <Database className="w-4 h-4" />
            Sauvegarder maintenant
          </Button>
        </div>

        {historique.length > 0 && (
          <div className="space-y-1.5 pt-2 border-t border-[#e5d8d0] dark:border-[#252d5c]">
            <p className="text-[11px] font-bold uppercase tracking-wider text-[#5a607a] dark:text-[#9aa3c7]">
              Dernières sauvegardes archivées
            </p>
            {historique.slice(0, 6).map((f) => (
              <div
                key={f.nom}
                className="flex items-center justify-between text-xs py-1.5 px-2.5 rounded-lg bg-[#faf6f3] dark:bg-[#1a2147]"
              >
                <span className="inline-flex items-center gap-1.5 font-mono text-[11px] text-[#181b2e] dark:text-white">
                  <HardDrive className="w-3.5 h-3.5 text-[#355CF5]" />
                  {f.nom}
                </span>
                <span className="text-[11px] text-[#848aa3]">
                  {Math.max(1, Math.round(f.taille_octets / 1024))} Ko · {f.modifie_le}
                </span>
              </div>
            ))}
          </div>
        )}
      </div>
    </Card>
  );
};
