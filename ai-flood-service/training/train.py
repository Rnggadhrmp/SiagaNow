import argparse
from pathlib import Path


def train(args):
    base = Path(args.base)
    data = Path(args.data)
    if not base.is_file():
        raise FileNotFoundError('Base weights must be an existing local file; automatic downloads are disabled.')
    if not data.is_file():
        raise FileNotFoundError('Dataset configuration must be an existing local file.')
    from ultralytics import YOLO
    return YOLO(str(base)).train(data=str(data), epochs=args.epochs, imgsz=640,
                                 project=args.project, name=args.name, seed=args.seed)


def parser():
    value = argparse.ArgumentParser()
    value.add_argument('--base', required=True, help='Existing local detection weights for transfer learning only')
    value.add_argument('--data', default='training/dataset.yaml')
    value.add_argument('--epochs', type=int, default=100)
    value.add_argument('--project', default='training/runs')
    value.add_argument('--name', default='siaganow-waterline')
    value.add_argument('--seed', type=int, default=26)
    return value


if __name__ == '__main__':
    train(parser().parse_args())

# Supply your own labeled dataset; no images/weights are bundled or downloaded.
