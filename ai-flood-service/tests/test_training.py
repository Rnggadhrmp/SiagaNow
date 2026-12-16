import sys
import tempfile
import unittest
from argparse import Namespace
from pathlib import Path
from unittest.mock import MagicMock, patch

from training.train import train


class TrainingPipelineTests(unittest.TestCase):
    def args(self, base, data):
        return Namespace(base=str(base), data=str(data), epochs=2,
                         project='training/runs', name='fixture', seed=26)

    def test_training_refuses_missing_local_base_weights(self):
        with self.assertRaisesRegex(FileNotFoundError, 'automatic downloads are disabled'):
            train(self.args('yolo-generic.pt', 'training/dataset.yaml'))

    def test_training_uses_explicit_local_files_and_reproducible_options(self):
        with tempfile.TemporaryDirectory() as directory:
            base = Path(directory) / 'base.pt'
            data = Path(directory) / 'dataset.yaml'
            base.write_bytes(b'fixture-only')
            data.write_text('names: {0: water_surface, 1: staff_gauge}', encoding='utf-8')
            fake = MagicMock()
            with patch.dict(sys.modules, {'ultralytics': fake}):
                train(self.args(base, data))
            fake.YOLO.assert_called_once_with(str(base))
            fake.YOLO.return_value.train.assert_called_once_with(
                data=str(data), epochs=2, imgsz=640,
                project='training/runs', name='fixture', seed=26)


if __name__ == '__main__':
    unittest.main()
