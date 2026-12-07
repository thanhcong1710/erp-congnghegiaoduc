// Danh sách Team Đào tạo – đồng bộ với app/Enums/TrainingTeam.php
export const TRAINING_TEAMS = [
  { label: 'ĐT - Team Hạ', value: 1 },
  { label: 'ĐT - Team Hương Giang', value: 2 },
  { label: 'ĐT - Team Hoàn', value: 3 },
]

export function findTrainingTeam(value) {
  return TRAINING_TEAMS.find(t => t.value == value) || null
}
